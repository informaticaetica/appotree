import Cocoa
import WebKit
import UniformTypeIdentifiers

struct Notebook {
    let file: URL
    func validate(_ data: Data) throws {
        guard let d = try JSONSerialization.jsonObject(with: data) as? [String:Any],
              let version = d["version"] as? Int,
              (version == 1 && d["notes"] is [[String:Any]]) ||
              (version == 2 && ["iv","salt","content"].allSatisfy({d[$0] is String}))
        else { throw CocoaError(.fileReadCorruptFile) }
    }
    func read() throws -> String {
        do {
            let data = try Data(contentsOf: file)
            try validate(data)
            return String(decoding: data, as: UTF8.self)
        } catch CocoaError.fileReadNoSuchFile { return "null" }
    }
    func save(_ text: String) throws {
        let data = Data(text.utf8)
        try validate(data)
        try FileManager.default.createDirectory(at: file.deletingLastPathComponent(), withIntermediateDirectories: true, attributes: [.posixPermissions: 0o700])
        try data.write(to: file, options: .atomic)
    }
}

@MainActor final class App: NSObject, NSApplicationDelegate, WKScriptMessageHandlerWithReply, WKNavigationDelegate {
    var window: NSWindow!
    var web: WKWebView!
    var ready = false
    var started = false
    let book = Notebook(file: URL.applicationSupportDirectory.appendingPathComponent("Appotree/quaderno.json"))
    func applicationDidFinishLaunching(_ notification: Notification) {
        let bar = NSMenu()
        func menu(_ title: String, _ items: [(String, Selector, String)]) {
            let root = NSMenuItem()
            bar.addItem(root)
            let sub = NSMenu(title: title)
            root.submenu = sub
            for (name, action, key) in items { sub.addItem(withTitle: name, action: action, keyEquivalent: key) }
        }
        menu("Appotree", [("Informazioni su Appotree",#selector(NSApplication.orderFrontStandardAboutPanel(_:)),""),("Nascondi Appotree",#selector(NSApplication.hide(_:)),"h"),("Esci da Appotree",#selector(NSApplication.terminate(_:)),"q")])
        menu("Modifica", [("Annulla",Selector(("undo:")),"z"),("Ripristina",Selector(("redo:")),"Z"),("Taglia",#selector(NSText.cut(_:)),"x"),("Copia",#selector(NSText.copy(_:)),"c"),("Incolla",#selector(NSText.paste(_:)),"v"),("Seleziona tutto",#selector(NSText.selectAll(_:)),"a")])
        menu("Finestra",[("Contrai",#selector(NSWindow.performMiniaturize(_:)),"m"),("Chiudi",#selector(NSWindow.performClose(_:)),"w")])
        NSApp.mainMenu = bar
        let config = WKWebViewConfiguration()
        config.websiteDataStore = .nonPersistent()
        config.userContentController.addScriptMessageHandler(self, contentWorld: .page, name: "appotree")
        web = WKWebView(frame:.zero,configuration:config)
        web.navigationDelegate = self
        let size = NSScreen.main?.visibleFrame.size ?? CGSize(width:1200,height:800)
        window = NSWindow(contentRect:NSMakeRect(0,0,min(1180,size.width-40),min(820,size.height-60)),styleMask:[.titled,.resizable,.closable,.miniaturizable],backing:.buffered,defer:false)
        window.title = "Appotree · Quaderno personale"
        window.minSize = NSSize(width:700,height:500)
        window.isReleasedWhenClosed = false
        window.contentView = web
        window.center()
        window.setFrameAutosaveName("AppotreeSwift")
        window.makeKeyAndOrderFront(nil)
        NSApp.activate(ignoringOtherApps:true)
        do {
            let url = Bundle.main.url(forResource:"appotree",withExtension:"html") ?? URL(fileURLWithPath:#filePath).deletingLastPathComponent().appendingPathComponent("appotree.html")
            let page = try String(contentsOf:url,encoding:.utf8)
            web.loadHTMLString(page,baseURL:URL(string:"https://appotree.invalid/"))
        } catch { NSAlert(error:error).runModal() }
    }
    func webView(_ webView: WKWebView, decidePolicyFor action: WKNavigationAction, decisionHandler: @escaping (WKNavigationActionPolicy)->Void) {
        guard !started, action.navigationType == .other else { decisionHandler(.cancel);return }
        started = true
        decisionHandler(.allow)
    }
    func webViewWebContentProcessDidTerminate(_ webView: WKWebView) {
        ready=false
        let a=NSAlert()
        a.messageText="Editor interrotto. Riapri Appotree per recuperare l’ultimo salvataggio."
        a.runModal()
    }
    func applicationShouldTerminateAfterLastWindowClosed(_ sender:NSApplication)->Bool { true }
    func userContentController(_ controller:WKUserContentController, didReceive message:WKScriptMessage, replyHandler: @escaping (Any?, String?)->Void) {
        guard message.frameInfo.isMainFrame, message.webView === web, let args=message.body as? [String:String], let action=args["action"], let text=args["text"] else { replyHandler(nil,"Richiesta non valida");return }
        do {
            switch action {
            case "load":
                let value=try book.read()
                ready=true
                replyHandler(value,nil)
            case "save" where ready:
                try book.save(text)
                replyHandler(true,nil)
            case "import", "importOpml", "importMarkdown":
                let panel=NSOpenPanel()
                if action == "importOpml" {
                    panel.allowedContentTypes = [UTType(filenameExtension: "opml"), .xml].compactMap { $0 }
                } else if action == "importMarkdown" {
                    panel.allowedContentTypes = [UTType(filenameExtension: "md"), UTType(filenameExtension: "markdown"), .plainText].compactMap { $0 }
                } else {
                    panel.allowedContentTypes = [UTType(filenameExtension: "appo", conformingTo: .data), .json, .plainText].compactMap { $0 }
                }
                guard panel.runModal() == .OK, let url=panel.url else {replyHandler(false,nil);return}
                let content=try String(contentsOf:url,encoding:.utf8)
                replyHandler(content,nil)
            case "export":
                let panel=NSSavePanel()
                panel.nameFieldStringValue=args["filename"] ?? "Appotree.json"
                guard panel.runModal() == .OK, let url=panel.url else {replyHandler(false,nil);return}
                try text.write(to:url,atomically:true,encoding:.utf8)
                replyHandler(true,nil)
            case "alert","confirm":
                let a=NSAlert()
                a.messageText="Appotree"
                a.informativeText=text
                a.addButton(withTitle:action=="alert" ? "OK":"Annulla")
                if action=="confirm" {a.addButton(withTitle:"Conferma")}
                replyHandler(a.runModal() == .alertSecondButtonReturn,nil)
            case "copy":
                NSPasteboard.general.clearContents()
                replyHandler(NSPasteboard.general.setString(text,forType:.string),nil)
            case "mailBackup":
                // Opens a new Mail message with the encrypted backup attached.
                let name=(args["filename"] ?? "Appotree.appo").replacingOccurrences(of:"/",with:"-")
                let dir=FileManager.default.temporaryDirectory.appendingPathComponent("Appotree backup",isDirectory:true)
                try FileManager.default.createDirectory(at:dir,withIntermediateDirectories:true)
                let file=dir.appendingPathComponent(name)
                try text.write(to:file,atomically:true,encoding:.utf8)
                let body=args["body"] ?? ""
                if let mail=NSSharingService(named:.composeEmail), mail.canPerform(withItems:[body,file]) {
                    mail.subject=args["subject"] ?? "Backup Appotree"
                    mail.perform(withItems:[body,file])
                    replyHandler("sent",nil)
                } else {
                    let panel=NSSavePanel()
                    panel.nameFieldStringValue=name
                    guard panel.runModal() == .OK, let url=panel.url else {replyHandler(false,nil);return}
                    try text.write(to:url,atomically:true,encoding:.utf8)
                    var mailto=URLComponents(string:"mailto:")!
                    mailto.queryItems=[URLQueryItem(name:"subject",value:args["subject"] ?? ""),URLQueryItem(name:"body",value:body+"\n\nAllega il file "+url.lastPathComponent+".")]
                    if let link=mailto.url {NSWorkspace.shared.open(link)}
                    NSWorkspace.shared.activateFileViewerSelecting([url])
                    replyHandler("saved",nil)
                }
            case "fullscreen":
                let entering = !window.styleMask.contains(.fullScreen)
                window.collectionBehavior.insert(.fullScreenPrimary)
                window.toggleFullScreen(nil)
                replyHandler(entering,nil)
            case "openLink":
                guard let url=URL(string:text), ["http","https"].contains(url.scheme?.lowercased() ?? "") else {replyHandler(nil,"Link non valido");return}
                replyHandler(NSWorkspace.shared.open(url),nil)
            case "online":
                replyHandler(NSWorkspace.shared.open(URL(string:"https://lucilio.it/marco/")!),nil)
            default:replyHandler(nil,"Operazione non disponibile")
            }
        } catch {replyHandler(nil,error.localizedDescription)}
    }
}

if CommandLine.arguments.contains("--test-storage") {
    let dir=FileManager.default.temporaryDirectory.appendingPathComponent(UUID().uuidString)
    defer {try? FileManager.default.removeItem(at:dir)}
    let sample=Notebook(file:dir.appendingPathComponent("test.json"))
    let empty=try sample.read()
    precondition(empty=="null")
    for value in [#"{"version":1,"notes":[{"title":"Test è 🌳"}]}"#,#"{"version":2,"content":"abc","iv":"a","salt":"x"}"#] {
        try sample.save(value)
        do {try sample.save("null");fatalError("Invalid archive accepted")} catch {}
        let check=try sample.read()
        precondition(check==value)
    }
    print("Storage OK")
} else {
    MainActor.assumeIsolated {
    let app=NSApplication.shared
    let delegate=App()
    app.setActivationPolicy(.regular)
    app.delegate=delegate
    withExtendedLifetime(delegate) { app.run() }
    }
}
