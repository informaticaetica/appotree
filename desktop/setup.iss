[Setup]
AppId=it.lucilio.appotree
AppName=Appotree
AppVersion=1.3.2
DefaultDirName={localappdata}\Programs\Appotree
PrivilegesRequired=lowest
ArchitecturesAllowed=x64compatible
ArchitecturesInstallIn64BitMode=x64compatible
OutputDir=dist
OutputBaseFilename=Appotree-Setup-1.3.2
SetupIconFile=Appotree.ico
UninstallDisplayIcon={app}\Appotree.exe
Compression=lzma2/fast
SolidCompression=yes
WizardStyle=modern
DisableProgramGroupPage=yes
[Languages]
Name: "italian"; MessagesFile: "compiler:Languages\Italian.isl"
[Files]
Source: "published\*"; DestDir: "{app}"; Flags: recursesubdirs ignoreversion
[Icons]
Name: "{autoprograms}\Appotree"; Filename: "{app}\Appotree.exe"
[Run]
Filename: "{app}\Appotree.exe"; Description: "Avvia Appotree"; Flags: nowait postinstall skipifsilent
