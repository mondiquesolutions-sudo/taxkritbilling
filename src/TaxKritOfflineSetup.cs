using System;
using System.Diagnostics;
using System.Drawing;
using System.IO;
using System.IO.Compression;
using System.Reflection;
using System.Windows.Forms;

namespace TaxKritSetup
{
    public class SetupWizardForm : Form
    {
        private TextBox txtInstallDir;
        private CheckBox chkDesktopShortcut;
        private CheckBox chkLaunchAfterInstall;
        private ProgressBar progressBar;
        private Label lblProgressStatus;
        private Button btnInstall;
        private Button btnBrowse;
        private TextBox txtLog;

        public SetupWizardForm()
        {
            this.Text = "TaxKrit Enterprise GST ERP — Offline Windows Installer Wizard (v2.0)";
            this.Size = new Size(680, 500);
            this.StartPosition = FormStartPosition.CenterScreen;
            this.FormBorderStyle = FormBorderStyle.FixedDialog;
            this.MaximizeBox = false;
            this.BackColor = Color.FromArgb(248, 250, 252);
            this.Font = new Font("Segoe UI", 9.5F, FontStyle.Regular);

            BuildWizardUi();
        }

        private void BuildWizardUi()
        {
            Panel banner = new Panel
            {
                Dock = DockStyle.Top,
                Height = 84,
                BackColor = Color.FromArgb(15, 23, 42)
            };

            Label lblTitle = new Label
            {
                Text = "TaxKrit Enterprise GST ERP — Offline Setup Wizard",
                ForeColor = Color.White,
                Font = new Font("Segoe UI", 13.5F, FontStyle.Bold),
                Location = new Point(20, 16),
                AutoSize = true
            };

            Label lblDesc = new Label
            {
                Text = "Simplify Tax. Empower Tomorrow. • Multi-GSTIN (7 Themes), Accounting, Inventory & SuperAdmin",
                ForeColor = Color.FromArgb(52, 211, 153),
                Font = new Font("Segoe UI", 8.8F, FontStyle.Regular),
                Location = new Point(22, 46),
                AutoSize = true
            };

            banner.Controls.Add(lblTitle);
            banner.Controls.Add(lblDesc);
            this.Controls.Add(banner);

            Label lblDir = new Label
            {
                Text = "Destination Installation Folder:",
                Font = new Font("Segoe UI", 9.5F, FontStyle.Bold),
                Location = new Point(22, 98),
                AutoSize = true
            };
            this.Controls.Add(lblDir);

            txtInstallDir = new TextBox
            {
                Text = @"C:\TaxKrit-GST-ERP",
                Location = new Point(22, 122),
                Size = new Size(515, 28),
                Font = new Font("Consolas", 10F, FontStyle.Regular)
            };
            this.Controls.Add(txtInstallDir);

            btnBrowse = new Button
            {
                Text = "Browse...",
                Location = new Point(545, 120),
                Size = new Size(95, 29),
                BackColor = Color.White,
                FlatStyle = FlatStyle.System
            };
            btnBrowse.Click += (s, e) =>
            {
                using (FolderBrowserDialog fbd = new FolderBrowserDialog())
                {
                    fbd.SelectedPath = txtInstallDir.Text;
                    if (fbd.ShowDialog() == DialogResult.OK)
                    {
                        txtInstallDir.Text = fbd.SelectedPath;
                    }
                }
            };
            this.Controls.Add(btnBrowse);

            chkDesktopShortcut = new CheckBox
            {
                Text = "Create Desktop Shortcut (TaxKrit GST ERP)",
                Checked = true,
                Location = new Point(22, 162),
                AutoSize = true,
                Font = new Font("Segoe UI", 9.5F, FontStyle.Regular)
            };
            this.Controls.Add(chkDesktopShortcut);

            chkLaunchAfterInstall = new CheckBox
            {
                Text = "Launch TaxKrit ERP Control Center after installation completes",
                Checked = true,
                Location = new Point(22, 190),
                AutoSize = true,
                Font = new Font("Segoe UI", 9.5F, FontStyle.Regular)
            };
            this.Controls.Add(chkLaunchAfterInstall);

            lblProgressStatus = new Label
            {
                Text = "Ready to install offline package.",
                Location = new Point(22, 226),
                AutoSize = true,
                ForeColor = Color.FromArgb(51, 65, 85),
                Font = new Font("Segoe UI", 9F, FontStyle.Bold)
            };
            this.Controls.Add(lblProgressStatus);

            progressBar = new ProgressBar
            {
                Location = new Point(22, 248),
                Size = new Size(618, 22),
                Minimum = 0,
                Maximum = 100,
                Value = 0
            };
            this.Controls.Add(progressBar);

            txtLog = new TextBox
            {
                Multiline = true,
                ReadOnly = true,
                ScrollBars = ScrollBars.Vertical,
                Location = new Point(22, 280),
                Size = new Size(618, 118),
                BackColor = Color.FromArgb(15, 23, 42),
                ForeColor = Color.FromArgb(167, 243, 208),
                Font = new Font("Consolas", 8.5F, FontStyle.Regular)
            };
            this.Controls.Add(txtLog);

            btnInstall = new Button
            {
                Text = "Install TaxKrit GST ERP Offline Now",
                Location = new Point(360, 410),
                Size = new Size(280, 38),
                BackColor = Color.FromArgb(5, 150, 105),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat,
                Font = new Font("Segoe UI", 9.5F, FontStyle.Bold),
                Cursor = Cursors.Hand
            };
            btnInstall.Click += (s, e) => RunInstallation();
            this.Controls.Add(btnInstall);

            Log("Offline Windows Installer initialized.");
            Log("Embedded Package: TaxKrit Enterprise GST ERP Suite (Web + API + Desktop Control Center).");
        }

        private void Log(string msg)
        {
            txtLog.AppendText("[" + DateTime.Now.ToString("HH:mm:ss") + "] " + msg + Environment.NewLine);
        }

        private void RunInstallation()
        {
            string targetDir = txtInstallDir.Text.Trim();
            if (string.IsNullOrEmpty(targetDir))
            {
                MessageBox.Show("Please specify a valid installation folder.", "Validation", MessageBoxButtons.OK, MessageBoxIcon.Warning);
                return;
            }

            btnInstall.Enabled = false;
            btnBrowse.Enabled = false;
            progressBar.Value = 10;
            lblProgressStatus.Text = "Creating installation directories...";
            Application.DoEvents();

            try
            {
                if (!Directory.Exists(targetDir))
                {
                    Directory.CreateDirectory(targetDir);
                }

                string tempZip = Path.Combine(Path.GetTempPath(), "TaxKrit_Offline_Payload_" + Guid.NewGuid().ToString("N") + ".zip");
                lblProgressStatus.Text = "Extracting embedded offline archive...";
                progressBar.Value = 30;
                Application.DoEvents();

                using (Stream resStream = Assembly.GetExecutingAssembly().GetManifestResourceStream("Payload.zip"))
                {
                    if (resStream == null)
                    {
                        throw new Exception("Embedded Payload.zip resource not found in setup executable.");
                    }
                    using (FileStream fs = new FileStream(tempZip, FileMode.Create, FileAccess.Write))
                    {
                        resStream.CopyTo(fs);
                    }
                }

                Log("Extracting files to " + targetDir + " ...");
                ExtractZipOverwrite(tempZip, targetDir);
                if (File.Exists(tempZip)) File.Delete(tempZip);

                progressBar.Value = 70;
                lblProgressStatus.Text = "Configuring offline storage & environment (.env)...";
                Application.DoEvents();

                string[] requiredDirs = new string[]
                {
                    @"bootstrap\cache",
                    @"storage\app\public\businesses\logos",
                    @"storage\app\public\businesses\signatures",
                    @"storage\framework\cache\data",
                    @"storage\framework\sessions",
                    @"storage\framework\views",
                    @"storage\logs"
                };

                foreach (string sub in requiredDirs)
                {
                    string full = Path.Combine(targetDir, sub);
                    if (!Directory.Exists(full)) Directory.CreateDirectory(full);
                }

                // Clear stale package discovery cache
                string pkgCache = Path.Combine(targetDir, @"bootstrap\cache\packages.php");
                string svcCache = Path.Combine(targetDir, @"bootstrap\cache\services.php");
                if (File.Exists(pkgCache)) File.Delete(pkgCache);
                if (File.Exists(svcCache)) File.Delete(svcCache);

                string envExample = Path.Combine(targetDir, ".env.example");
                string envFile = Path.Combine(targetDir, ".env");
                if (File.Exists(envExample) && !File.Exists(envFile))
                {
                    File.Copy(envExample, envFile, true);
                    Log("Created .env configuration from .env.example.");
                }

                if (chkDesktopShortcut.Checked)
                {
                    progressBar.Value = 85;
                    lblProgressStatus.Text = "Creating Windows Desktop Shortcut...";
                    Application.DoEvents();
                    CreateDesktopShortcut(targetDir);
                    Log("Created Desktop Shortcut: TaxKrit GST ERP.");
                }

                progressBar.Value = 100;
                lblProgressStatus.Text = "Installation Completed Successfully!";
                Log("SUCCESS: Installed TaxKrit GST ERP to " + targetDir);

                MessageBox.Show(
                    "TaxKrit Enterprise GST ERP has been installed offline to:\n" + targetDir +
                    "\n\nBusiness Portal: http://127.0.0.1:8000/login\nSuperAdmin Portal: http://127.0.0.1:8000/superadmin/login",
                    "Installation Complete",
                    MessageBoxButtons.OK,
                    MessageBoxIcon.Information
                );

                if (chkLaunchAfterInstall.Checked)
                {
                    string launcherPath = Path.Combine(targetDir, "TaxKrit-ERP-Launcher.exe");
                    if (File.Exists(launcherPath))
                    {
                        Process.Start(new ProcessStartInfo(launcherPath) { WorkingDirectory = targetDir, UseShellExecute = true });
                    }
                }

                this.Close();
            }
            catch (Exception ex)
            {
                progressBar.Value = 0;
                lblProgressStatus.Text = "Installation Failed: " + ex.Message;
                Log("ERROR: " + ex.ToString());
                MessageBox.Show("An error occurred during installation:\n\n" + ex.Message, "Setup Error", MessageBoxButtons.OK, MessageBoxIcon.Error);
                btnInstall.Enabled = true;
                btnBrowse.Enabled = true;
            }
        }

        private void ExtractZipOverwrite(string zipPath, string destFolder)
        {
            using (ZipArchive archive = ZipFile.OpenRead(zipPath))
            {
                foreach (ZipArchiveEntry entry in archive.Entries)
                {
                    string fullPath = Path.Combine(destFolder, entry.FullName);
                    string directory = Path.GetDirectoryName(fullPath);
                    if (!string.IsNullOrEmpty(directory) && !Directory.Exists(directory))
                    {
                        Directory.CreateDirectory(directory);
                    }
                    if (!string.IsNullOrEmpty(entry.Name))
                    {
                        entry.ExtractToFile(fullPath, true);
                    }
                }
            }
        }

        private void CreateDesktopShortcut(string targetDir)
        {
            try
            {
                string launcherExe = Path.Combine(targetDir, "TaxKrit-ERP-Launcher.exe");
                string psCmd = string.Format(
                    "$ws = New-Object -ComObject WScript.Shell; " +
                    "$dt = [Environment]::GetFolderPath('Desktop'); " +
                    "$s = $ws.CreateShortcut((Join-Path $dt 'TaxKrit GST ERP.lnk')); " +
                    "$s.TargetPath = '{0}'; " +
                    "$s.WorkingDirectory = '{1}'; " +
                    "$s.Description = 'Launch TaxKrit Enterprise GST ERP'; " +
                    "$s.Save();",
                    launcherExe.Replace("'", "''"),
                    targetDir.Replace("'", "''")
                );

                ProcessStartInfo psi = new ProcessStartInfo
                {
                    FileName = "powershell.exe",
                    Arguments = "-NoProfile -ExecutionPolicy Bypass -Command \"" + psCmd + "\"",
                    CreateNoWindow = true,
                    UseShellExecute = false
                };
                Process.Start(psi).WaitForExit(5000);
            }
            catch (Exception ex)
            {
                Log("Warning: Could not create desktop shortcut automatically: " + ex.Message);
            }
        }

        [STAThread]
        public static void Main()
        {
            Application.EnableVisualStyles();
            Application.SetCompatibleTextRenderingDefault(false);
            Application.Run(new SetupWizardForm());
        }
    }
}
