; =============================================================================
; TaxKrit Enterprise GST, Invoice, Accounting & Multi-GSTIN ERP
; Inno Setup Offline Windows Installer Script (.iss)
; Tagline: Simplify Tax. Empower Tomorrow.
; =============================================================================

#define MyAppName "TaxKrit Enterprise GST ERP"
#define MyAppVersion "2.0.0"
#define MyAppPublisher "TaxKrit Technologies"
#define MyAppURL "http://127.0.0.1:8000"
#define MyAppExeName "TaxKrit-ERP-Launcher.exe"

[Setup]
AppId={{8F94C2B1-52D8-4E69-9A14-7D8E2190C512}
AppName={#MyAppName}
AppVersion={#MyAppVersion}
AppPublisher={#MyAppPublisher}
AppPublisherURL={#MyAppURL}
DefaultDirName=C:\TaxKrit-GST-ERP
DefaultGroupName={#MyAppName}
DisableProgramGroupPage=yes
OutputDir=..\dist
OutputBaseFilename=TaxKrit-GST-ERP-Offline-Setup
Compression=lzma2/ultra64
SolidCompression=yes
WizardStyle=modern
PrivilegesRequired=lowest

[Languages]
Name: "english"; MessagesFile: "compiler:Default.isl"

[Tasks]
Name: "desktopicon"; Description: "{cm:CreateDesktopIcon}"; GroupDescription: "{cm:AdditionalIcons}"; Flags: unchecked

[Files]
Source: "..\*"; DestDir: "{app}"; Excludes: "dist\*,node_modules\*,.git\*"; Flags: ignoreversion recursesubdirs createallsubdirs

[Icons]
Name: "{autoprograms}\{#MyAppName}"; Filename: "{app}\{#MyAppExeName}"
Name: "{autodesktop}\{#MyAppName}"; Filename: "{app}\{#MyAppExeName}"; Tasks: desktopicon

[Run]
Filename: "{app}\{#MyAppExeName}"; Description: "{cm:LaunchProgram,{#StringChange(MyAppName, '&', '&&')}}"; Flags: nowait postinstall skipifsilent
