using System;
using System.Diagnostics;
using System.Drawing;
using System.IO;
using System.Windows.Forms;

namespace TaxKritErp
{
    public class LauncherForm : Form
    {
        private Label lblStatus;
        private Label lblPhpPath;
        private TextBox txtLogs;
        private Button btnStartServer;
        private Button btnStopServer;
        private Button btnOpenBusiness;
        private Button btnOpenSuperAdmin;
        private Button btnMigrateSeed;
        private Button btnClearCache;
        private Process serverProcess;
        private string appRoot;
        private string phpBin;

        public LauncherForm()
        {
            this.Text = "TaxKrit Enterprise GST ERP — Desktop Control Center (v2.0)";
            this.Size = new Size(760, 540);
            this.StartPosition = FormStartPosition.CenterScreen;
            this.FormBorderStyle = FormBorderStyle.FixedSingle;
            this.MaximizeBox = false;
            this.BackColor = Color.FromArgb(248, 250, 252);
            this.Font = new Font("Segoe UI", 9.5F, FontStyle.Regular);

            appRoot = AppDomain.CurrentDomain.BaseDirectory.TrimEnd('\\');
            if (appRoot.EndsWith("windows-installer", StringComparison.OrdinalIgnoreCase))
            {
                appRoot = Directory.GetParent(appRoot).FullName;
            }

            phpBin = DetectPhpBinary();
            BuildUi();
            CleanStaleCollisionCache();
        }

        private string DetectPhpBinary()
        {
            string[] candidates = new string[]
            {
                Path.Combine(appRoot, "runtime", "php", "php.exe"),
                @"C:\xampp\php\php.exe",
                @"C:\wamp64\bin\php\php8.3.0\php.exe",
                @"C:\wamp64\bin\php\php8.2.0\php.exe"
            };

            foreach (string c in candidates)
            {
                if (File.Exists(c)) return c;
            }

            if (Directory.Exists(@"C:\laragon\bin\php"))
            {
                try
                {
                    string[] dirs = Directory.GetDirectories(@"C:\laragon\bin\php", "php*");
                    if (dirs.Length > 0 && File.Exists(Path.Combine(dirs[dirs.Length - 1], "php.exe")))
                    {
                        return Path.Combine(dirs[dirs.Length - 1], "php.exe");
                    }
                }
                catch { }
            }

            return "php";
        }

        private void CleanStaleCollisionCache()
        {
            try
            {
                string collisionDir = Path.Combine(appRoot, "vendor", "nunomaduro", "collision");
                if (!Directory.Exists(collisionDir))
                {
                    string pkgCache = Path.Combine(appRoot, "bootstrap", "cache", "packages.php");
                    string svcCache = Path.Combine(appRoot, "bootstrap", "cache", "services.php");
                    if (File.Exists(pkgCache)) File.Delete(pkgCache);
                    if (File.Exists(svcCache)) File.Delete(svcCache);
                }
            }
            catch { }
        }

        private void BuildUi()
        {
            Panel header = new Panel
            {
                Dock = DockStyle.Top,
                Height = 80,
                BackColor = Color.FromArgb(15, 23, 42)
            };

            int textLeft = 20;
            string logoPath = Path.Combine(appRoot, "public", "images", "taxkrit-logo.png");
            if (!File.Exists(logoPath))
            {
                logoPath = Path.Combine(appRoot, "windows-installer", "assets", "taxkrit-logo.png");
            }

            if (File.Exists(logoPath))
            {
                try
                {
                    PictureBox pb = new PictureBox
                    {
                        Image = Image.FromFile(logoPath),
                        SizeMode = PictureBoxSizeMode.Zoom,
                        Size = new Size(58, 58),
                        Location = new Point(16, 11),
                        BackColor = Color.White
                    };
                    header.Controls.Add(pb);
                    textLeft = 86;
                }
                catch { }
            }

            Label lblTitle = new Label
            {
                Text = "TAXKRIT — Enterprise GST, Invoice & Multi-GSTIN ERP",
                ForeColor = Color.White,
                Font = new Font("Segoe UI", 13.5F, FontStyle.Bold),
                Location = new Point(textLeft, 14),
                AutoSize = true
            };

            Label lblSub = new Label
            {
                Text = "Simplify Tax. Empower Tomorrow. • Offline Desktop Server & Control Center",
                ForeColor = Color.FromArgb(52, 211, 153),
                Font = new Font("Segoe UI", 9F, FontStyle.Regular),
                Location = new Point(textLeft, 44),
                AutoSize = true
            };

            header.Controls.Add(lblTitle);
            header.Controls.Add(lblSub);
            this.Controls.Add(header);

            GroupBox grpStatus = new GroupBox
            {
                Text = "Offline Runtime & Server Status",
                Location = new Point(20, 92),
                Size = new Size(705, 82),
                Font = new Font("Segoe UI", 9.5F, FontStyle.Bold)
            };

            lblStatus = new Label
            {
                Text = "● Server Status: STOPPED (Port 8000)",
                ForeColor = Color.FromArgb(185, 28, 28),
                Font = new Font("Segoe UI", 10F, FontStyle.Bold),
                Location = new Point(16, 26),
                AutoSize = true
            };

            lblPhpPath = new Label
            {
                Text = "PHP Runtime: " + phpBin + "   |   App Root: " + appRoot,
                ForeColor = Color.FromArgb(71, 85, 105),
                Font = new Font("Segoe UI", 8.5F, FontStyle.Regular),
                Location = new Point(16, 52),
                AutoSize = true
            };

            grpStatus.Controls.Add(lblStatus);
            grpStatus.Controls.Add(lblPhpPath);
            this.Controls.Add(grpStatus);

            btnStartServer = CreateButton("▶ Start TaxKrit ERP Server", new Point(20, 186), new Size(225, 42), Color.FromArgb(5, 150, 105));
            btnStartServer.Click += (s, e) => StartServer();

            btnStopServer = CreateButton("■ Stop ERP Server", new Point(255, 186), new Size(170, 42), Color.FromArgb(225, 29, 72));
            btnStopServer.Enabled = false;
            btnStopServer.Click += (s, e) => StopServer();

            btnOpenBusiness = CreateButton("🌐 Open Business ERP (/login)", new Point(435, 186), new Size(290, 42), Color.FromArgb(79, 70, 229));
            btnOpenBusiness.Click += (s, e) => OpenUrl("http://127.0.0.1:8000/login");

            btnOpenSuperAdmin = CreateButton("🛡 Open SuperAdmin (/superadmin/login)", new Point(20, 238), new Size(265, 38), Color.FromArgb(30, 41, 59));
            btnOpenSuperAdmin.Click += (s, e) => OpenUrl("http://127.0.0.1:8000/superadmin/login");

            btnMigrateSeed = CreateButton("⚙ Migrate & Seed Clean DB", new Point(295, 238), new Size(215, 38), Color.FromArgb(217, 119, 6));
            btnMigrateSeed.Click += (s, e) => RunArtisan("migrate --seed --force");

            btnClearCache = CreateButton("🧹 Clear Cache & Fix Autoload", new Point(520, 238), new Size(205, 38), Color.FromArgb(71, 85, 105));
            btnClearCache.Click += (s, e) =>
            {
                CleanStaleCollisionCache();
                RunArtisan("optimize:clear");
            };

            this.Controls.Add(btnStartServer);
            this.Controls.Add(btnStopServer);
            this.Controls.Add(btnOpenBusiness);
            this.Controls.Add(btnOpenSuperAdmin);
            this.Controls.Add(btnMigrateSeed);
            this.Controls.Add(btnClearCache);

            txtLogs = new TextBox
            {
                Multiline = true,
                ReadOnly = true,
                ScrollBars = ScrollBars.Vertical,
                Location = new Point(20, 290),
                Size = new Size(705, 195),
                BackColor = Color.FromArgb(15, 23, 42),
                ForeColor = Color.FromArgb(167, 243, 208),
                Font = new Font("Consolas", 9F, FontStyle.Regular)
            };
            this.Controls.Add(txtLogs);

            AppendLog("TaxKrit Enterprise GST ERP Control Center Ready.");
            AppendLog("Brand / White-Label    : TaxKrit (Simplify Tax. Empower Tomorrow.)");
            AppendLog("Clean Database Mode    : All demo products, demo parties & demo vouchers CLEARED.");
            AppendLog("SuperAdmin Master Login: care.mondique@gmail.com / Adminsuper@123");
        }

        private Button CreateButton(string text, Point loc, Size size, Color bg)
        {
            return new Button
            {
                Text = text,
                Location = loc,
                Size = size,
                BackColor = bg,
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat,
                Font = new Font("Segoe UI", 9F, FontStyle.Bold),
                Cursor = Cursors.Hand
            };
        }

        private void AppendLog(string line)
        {
            if (txtLogs.InvokeRequired)
            {
                txtLogs.Invoke(new Action<string>(AppendLog), line);
                return;
            }
            txtLogs.AppendText("[" + DateTime.Now.ToString("HH:mm:ss") + "] " + line + Environment.NewLine);
        }

        private void StartServer()
        {
            if (serverProcess != null && !serverProcess.HasExited)
            {
                AppendLog("Server is already running on http://127.0.0.1:8000");
                return;
            }

            CleanStaleCollisionCache();
            string publicDir = Path.Combine(appRoot, "public");
            string routerPhp = Path.Combine(appRoot, "vendor", "laravel", "framework", "src", "Illuminate", "Foundation", "resources", "server.php");
            string args = File.Exists(routerPhp)
                ? string.Format("-S 127.0.0.1:8000 -t \"{0}\" \"{1}\"", publicDir, routerPhp)
                : string.Format("-S 127.0.0.1:8000 -t \"{0}\"", publicDir);

            try
            {
                ProcessStartInfo psi = new ProcessStartInfo
                {
                    FileName = phpBin,
                    Arguments = args,
                    WorkingDirectory = appRoot,
                    UseShellExecute = false,
                    CreateNoWindow = true,
                    RedirectStandardOutput = true,
                    RedirectStandardError = true
                };

                serverProcess = new Process { StartInfo = psi, EnableRaisingEvents = true };
                serverProcess.OutputDataReceived += (s, e) => { if (!string.IsNullOrEmpty(e.Data)) AppendLog(e.Data); };
                serverProcess.ErrorDataReceived += (s, e) => { if (!string.IsNullOrEmpty(e.Data)) AppendLog(e.Data); };
                serverProcess.Start();
                serverProcess.BeginOutputReadLine();
                serverProcess.BeginErrorReadLine();

                lblStatus.Text = "● Server Status: RUNNING ON http://127.0.0.1:8000";
                lblStatus.ForeColor = Color.FromArgb(5, 150, 105);
                btnStartServer.Enabled = false;
                btnStopServer.Enabled = true;
                AppendLog("Started TaxKrit Offline ERP Server at http://127.0.0.1:8000");
            }
            catch (Exception ex)
            {
                AppendLog("ERROR starting PHP server: " + ex.Message);
                MessageBox.Show("Could not start PHP server. Ensure PHP 8.2+ is installed in C:\\xampp\\php or PATH.\n\n" + ex.Message,
                    "PHP Runtime Error", MessageBoxButtons.OK, MessageBoxIcon.Error);
            }
        }

        private void StopServer()
        {
            try
            {
                if (serverProcess != null && !serverProcess.HasExited)
                {
                    serverProcess.Kill();
                    serverProcess.Dispose();
                    serverProcess = null;
                }
                lblStatus.Text = "● Server Status: STOPPED (Port 8000)";
                lblStatus.ForeColor = Color.FromArgb(185, 28, 28);
                btnStartServer.Enabled = true;
                btnStopServer.Enabled = false;
                AppendLog("Stopped TaxKrit Offline ERP Server.");
            }
            catch (Exception ex)
            {
                AppendLog("Error stopping server: " + ex.Message);
            }
        }

        private void RunArtisan(string commandArgs)
        {
            CleanStaleCollisionCache();
            AppendLog("Running: php artisan " + commandArgs + " ...");
            try
            {
                ProcessStartInfo psi = new ProcessStartInfo
                {
                    FileName = phpBin,
                    Arguments = "artisan " + commandArgs,
                    WorkingDirectory = appRoot,
                    UseShellExecute = false,
                    CreateNoWindow = true,
                    RedirectStandardOutput = true,
                    RedirectStandardError = true
                };
                Process p = Process.Start(psi);
                string output = p.StandardOutput.ReadToEnd();
                string err = p.StandardError.ReadToEnd();
                p.WaitForExit();
                if (!string.IsNullOrWhiteSpace(output)) AppendLog(output.Trim());
                if (!string.IsNullOrWhiteSpace(err)) AppendLog(err.Trim());
            }
            catch (Exception ex)
            {
                AppendLog("Artisan error: " + ex.Message);
            }
        }

        private void OpenUrl(string url)
        {
            if (serverProcess == null || serverProcess.HasExited)
            {
                StartServer();
            }
            try
            {
                Process.Start(new ProcessStartInfo(url) { UseShellExecute = true });
            }
            catch (Exception ex)
            {
                AppendLog("Could not open browser: " + ex.Message);
            }
        }

        protected override void OnFormClosing(FormClosingEventArgs e)
        {
            StopServer();
            base.OnFormClosing(e);
        }

        [STAThread]
        public static void Main()
        {
            Application.EnableVisualStyles();
            Application.SetCompatibleTextRenderingDefault(false);
            Application.Run(new LauncherForm());
        }
    }
}
