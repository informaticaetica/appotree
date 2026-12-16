// SPDX-License-Identifier: GPL-3.0-only
using System.Diagnostics;
using System.Text.Json;
using Microsoft.Web.WebView2.Core;
using Microsoft.Web.WebView2.WinForms;

namespace Appotree;

internal static class Program
{
    [STAThread]
    static int Main(string[] args)
    {
        ApplicationConfiguration.Initialize();
        bool test = args.Contains("--smoke-test");
        string home = test ? Directory.CreateTempSubdirectory("Appotree-test-").FullName :
            File.Exists(Path.Combine(AppContext.BaseDirectory, "portable.flag"))
            ? Path.Combine(AppContext.BaseDirectory, "Dati")
            : Path.Combine(Environment.GetFolderPath(Environment.SpecialFolder.LocalApplicationData), "Appotree");
        try {
            Directory.CreateDirectory(home);
            using var guard = new FileStream(Path.Combine(home, "app.lock"), FileMode.OpenOrCreate, FileAccess.ReadWrite, FileShare.None);
            using var window = new NotebookWindow(home, test);
            Application.Run(window);
            return window.ExitCode;
        } catch (Exception ex) {
            if (!test) MessageBox.Show("Controlla che Appotree non sia già aperta e che la cartella sia scrivibile.\n"+ex.Message,"Appotree");
            return 1;
        } finally {
            if (test) { try { Directory.Delete(home,true); } catch (IOException) {} }
        }
    }
}

sealed class NotebookWindow : Form
{
    const string Page = "https://appotree.invalid/editor";
    readonly WebView2 view = new() { Dock = DockStyle.Fill };
    readonly string home, file;
    readonly bool test;
    bool loaded, ready, closing, allowExit;
    public int ExitCode { get; private set; }

    public NotebookWindow(string folder, bool smoke)
    {
        home=folder; file=Path.Combine(home,"quaderno.json"); test=smoke;
        ExitCode=test?2:0;
        Text="Appotree · Quaderno personale";
        Icon=System.Drawing.Icon.ExtractAssociatedIcon(Application.ExecutablePath);
        StartPosition=FormStartPosition.CenterScreen;
        Size=new Size(1160,810); MinimumSize=new Size(720,520);
        Controls.Add(view);
        Shown+=Initialize;
        FormClosing+=ClosingNotebook;
    }
    void Fail(Exception ex)
    {
        ExitCode=1; allowExit=true;
        if(!test) MessageBox.Show(this,ex.Message,"Appotree",MessageBoxButtons.OK,MessageBoxIcon.Error);
        Close();
    }
    async void Initialize(object? sender, EventArgs e)
    {
        try {
            var env=await CoreWebView2Environment.CreateAsync(null,Path.Combine(home,"WebView2"));
            await view.EnsureCoreWebView2Async(env);
            var core=view.CoreWebView2;
            core.Settings.AreBrowserAcceleratorKeysEnabled=false;
            core.Settings.AreHostObjectsAllowed=false;
            core.Settings.AreDevToolsEnabled=false;
            core.NewWindowRequested+=(_,a)=>a.Handled=true;
            core.NavigationStarting+=(_,a)=>a.Cancel=a.Uri!=Page || ready;
            core.PermissionRequested+=(_,a)=>a.State=CoreWebView2PermissionState.Deny;
            core.AddWebResourceRequestedFilter("*",CoreWebView2WebResourceContext.All);
            core.WebResourceRequested+=(_,a)=>{
                var stream=a.Request.Uri==Page ? typeof(Program).Assembly.GetManifestResourceStream("Appotree.Editor") : null;
                a.Response=env.CreateWebResourceResponse(stream,stream==null?404:200,stream==null?"Not Found":"OK","Content-Type: text/html; charset=utf-8\r\nCache-Control: no-store");
            };
            core.WebMessageReceived+=(_,a)=>{
                if(a.Source!=Page)return;
                string json=a.WebMessageAsJson;
                BeginInvoke(new Action(()=>Receive(json)));
            };
            core.Navigate(Page);
        } catch(WebView2RuntimeNotFoundException) {
            if(!test && MessageBox.Show("Installa Microsoft Edge WebView2 Runtime. Aprire il sito Microsoft?","Appotree",MessageBoxButtons.YesNo)==DialogResult.Yes)
                Browse("https://developer.microsoft.com/microsoft-edge/webview2/");
            ExitCode=3;allowExit=true;Close();
        } catch(Exception ex){Fail(ex);}
    }
    static void Browse(string url)=>Process.Start(new ProcessStartInfo(url){UseShellExecute=true});
    static string Validate(string text)
    {
        using var doc=JsonDocument.Parse(text);
        var root=doc.RootElement;
        int version=root.GetProperty("version").GetInt32();
        if(version==1 && root.GetProperty("notes").ValueKind==JsonValueKind.Array)return text;
        if(version==2 && new[]{"salt","iv","content"}.All(k=>root.GetProperty(k).ValueKind==JsonValueKind.String))return text;
        throw new InvalidDataException("Archivio non valido");
    }
    string ReadBook()
    {
        try{return Validate(File.ReadAllText(file));}
        catch(FileNotFoundException){return "null";}
    }
    void SaveBook(string text)
    {
        if(!loaded)throw new InvalidOperationException();
        string tmp=file+".tmp";
        using(var stream=new FileStream(tmp,FileMode.Create,FileAccess.Write,FileShare.None)){
            stream.Write(System.Text.Encoding.UTF8.GetBytes(Validate(text)));
            stream.Flush(true);
        }
        File.Move(tmp,file,true);
    }
    FormWindowState previousState=FormWindowState.Normal;
    object Dispatch(string action,string text,string filename,string subject="",string body="")
    {
        switch(action){
            case "load":var value=ReadBook();loaded=true;return value;
            case "save":SaveBook(text);return true;
            case "copy":Clipboard.SetText(text);return true;
            case "online":Browse("https://lucilio.it/marco/");return true;
            case "alert":MessageBox.Show(this,text,"Appotree");return true;
            case "confirm":return MessageBox.Show(this,text,"Appotree",MessageBoxButtons.YesNo,MessageBoxIcon.Question,MessageBoxDefaultButton.Button2)==DialogResult.Yes;
            case "importOpml":
                using(var outline=new OpenFileDialog{Filter="Outline OPML|*.opml;*.xml",CheckFileExists=true})
                    return outline.ShowDialog(this)==DialogResult.OK?File.ReadAllText(outline.FileName,new System.Text.UTF8Encoding(false,true)):false;
            case "importMarkdown":
                using(var markdown=new OpenFileDialog{Filter="Markdown|*.md;*.markdown;*.txt",CheckFileExists=true})
                    return markdown.ShowDialog(this)==DialogResult.OK?File.ReadAllText(markdown.FileName,new System.Text.UTF8Encoding(false,true)):false;
            case "import":
                using(var open=new OpenFileDialog{Filter="Backup Appotree|*.appo;*.json;*.txt",CheckFileExists=true})
                    return open.ShowDialog(this)==DialogResult.OK?Validate(File.ReadAllText(open.FileName)):false;
            case "export":
                using(var save=new SaveFileDialog{FileName=Path.GetFileName(filename),OverwritePrompt=true,DefaultExt=Path.GetExtension(filename).TrimStart('.')}) {
                    if(save.ShowDialog(this)!=DialogResult.OK)return false;
                    File.WriteAllText(save.FileName,text);return true;
                }
            case "mailBackup":
                // Windows has no standard way to attach a file to a new email: save the backup,
                // show it in Explorer and open a pre-filled email to attach it to.
                using(var save=new SaveFileDialog{FileName=Path.GetFileName(filename),OverwritePrompt=true,DefaultExt="appo",Filter="Backup Appotree|*.appo"}) {
                    if(save.ShowDialog(this)!=DialogResult.OK)return false;
                    File.WriteAllText(save.FileName,text);
                    Process.Start(new ProcessStartInfo("explorer.exe","/select,\""+save.FileName+"\""){UseShellExecute=true});
                    Browse("mailto:?subject="+Uri.EscapeDataString(subject)+"&body="+Uri.EscapeDataString(body+"\n\nAllega il file "+Path.GetFileName(save.FileName)+"."));
                    return "saved";
                }
            case "fullscreen":
                if(FormBorderStyle==FormBorderStyle.None){
                    FormBorderStyle=FormBorderStyle.Sizable;
                    WindowState=previousState;
                    return false;
                }
                previousState=WindowState;
                WindowState=FormWindowState.Normal;
                FormBorderStyle=FormBorderStyle.None;
                WindowState=FormWindowState.Maximized;
                return true;
            case "openLink":
                if(!Uri.TryCreate(text,UriKind.Absolute,out var link) || (link.Scheme!="http" && link.Scheme!="https"))throw new InvalidDataException("Link non valido");
                Browse(link.AbsoluteUri);return true;
            case "ready":
                ready=true;
                if(test)BeginInvoke(new Action(Smoke));
                return true;
            case "closed":
                if(closing)BeginInvoke(new Action(()=>Finish(text=="ok")));
                return true;
            default:throw new InvalidDataException();
        }
    }
    void Receive(string json)
    {
        if(IsDisposed || allowExit)return;
        int id=0;object? result=null;string? error=null;
        try{
            using var doc=JsonDocument.Parse(json);
            var req=doc.RootElement;
            id=req.GetProperty("id").GetInt32();
            string Field(string key)=>req.GetProperty(key).GetString()??"";
            string Optional(string key)=>req.TryGetProperty(key,out var v)?v.GetString()??"":"";
            result=Dispatch(Field("action"),Field("text"),Field("filename"),Optional("subject"),Optional("body"));
        }catch(Exception ex){error=ex.Message;}
        view.CoreWebView2.PostWebMessageAsJson(JsonSerializer.Serialize(new{id,result,error}));
    }
    async void Smoke()
    {
        try{
            var result=await view.CoreWebView2.ExecuteScriptAsync("(()=>{const t=document.getElementById('title');t.value='Test Appotree';t.dispatchEvent(new Event('input'));return !!crypto.subtle})()");
            for(int i=0;i<100;i++){
                await Task.Delay(100);
                if(result=="true" && ReadBook().Contains("Test Appotree")){
                    ExitCode=0;allowExit=true;Close();return;
                }
            }
            throw new InvalidDataException();
        }catch(Exception ex){Fail(ex);}
    }
    void Finish(bool ok)
    {
        if(!closing)return;
        closing=false;
        if(!ok && MessageBox.Show(this,"Salvataggio non riuscito. Uscire perdendo le modifiche?","Appotree",MessageBoxButtons.YesNo,MessageBoxIcon.Warning,MessageBoxDefaultButton.Button2)!=DialogResult.Yes)return;
        allowExit=true;Close();
    }
    async void ClosingNotebook(object? sender,FormClosingEventArgs e)
    {
        if(!ready||allowExit)return;
        e.Cancel=true;
        if(closing)return;
        closing=true;
        try{
            string state=await view.CoreWebView2.ExecuteScriptAsync("window.flushNotebook && window.canCloseNotebook() ? (window.flushNotebook(),true) : false");
            if(state!="true"){closing=false;MessageBox.Show("Chiudi la finestra di dialogo prima di uscire.");return;}
            await Task.Delay(10000);
            if(!IsDisposed && closing)Finish(false);
        }catch{if(!IsDisposed)Finish(false);}
    }
}
