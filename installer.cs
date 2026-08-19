using System;
using System.Diagnostics;
using System.IO;
using System.IO.Compression;
using System.Reflection;
using System.Windows.Forms;
using System.Drawing;

namespace PfaTrackerInstaller
{
    public class SetupForm : Form
    {
        private TextBox txtPath;
        private CheckBox chkDesktopShortcut;
        private CheckBox chkLaunchNow;
        private Button btnInstall;
        private ProgressBar progressBar;
        private Label lblStatus;

        public SetupForm()
        {
            this.Text = "PFA Vehicle Maintenance Tracker Setup";
            this.Size = new Size(520, 360);
            this.StartPosition = FormStartPosition.CenterScreen;
            this.FormBorderStyle = FormBorderStyle.FixedDialog;
            this.MaximizeBox = false;
            this.Icon = SystemIcons.Shield;

            Label lblTitle = new Label
            {
                Text = "PFA Vehicle Maintenance Tracker Setup Wizard",
                Font = new Font("Segoe UI", 12, FontStyle.Bold),
                Location = new Point(20, 15),
                AutoSize = true
            };
            this.Controls.Add(lblTitle);

            Label lblSub = new Label
            {
                Text = "Select installation folder to install PFA Vehicle Tracker for offline use.",
                Font = new Font("Segoe UI", 9),
                Location = new Point(20, 45),
                AutoSize = true
            };
            this.Controls.Add(lblSub);

            Label lblFolder = new Label
            {
                Text = "Install Folder:",
                Location = new Point(20, 85),
                AutoSize = true
            };
            this.Controls.Add(lblFolder);

            string defaultPath = Path.Combine(Environment.GetFolderPath(Environment.SpecialFolder.LocalApplicationData), "PFA-Vehicle-Tracker");
            txtPath = new TextBox
            {
                Text = defaultPath,
                Location = new Point(20, 110),
                Size = new Size(360, 25)
            };
            this.Controls.Add(txtPath);

            Button btnBrowse = new Button
            {
                Text = "Browse...",
                Location = new Point(390, 108),
                Size = new Size(90, 27)
            };
            btnBrowse.Click += (s, e) => {
                FolderBrowserDialog fbd = new FolderBrowserDialog();
                if (fbd.ShowDialog() == DialogResult.OK)
                {
                    txtPath.Text = Path.Combine(fbd.SelectedPath, "PFA-Vehicle-Tracker");
                }
            };
            this.Controls.Add(btnBrowse);

            chkDesktopShortcut = new CheckBox
            {
                Text = "Create Desktop Shortcut",
                Checked = true,
                Location = new Point(20, 150),
                AutoSize = true
            };
            this.Controls.Add(chkDesktopShortcut);

            chkLaunchNow = new CheckBox
            {
                Text = "Launch application after installation",
                Checked = true,
                Location = new Point(20, 180),
                AutoSize = true
            };
            this.Controls.Add(chkLaunchNow);

            progressBar = new ProgressBar
            {
                Location = new Point(20, 220),
                Size = new Size(460, 20),
                Visible = false
            };
            this.Controls.Add(progressBar);

            lblStatus = new Label
            {
                Location = new Point(20, 245),
                Size = new Size(460, 20),
                Text = "Ready to install."
            };
            this.Controls.Add(lblStatus);

            btnInstall = new Button
            {
                Text = "Install Now",
                Font = new Font("Segoe UI", 9, FontStyle.Bold),
                Location = new Point(360, 275),
                Size = new Size(120, 32),
                BackColor = Color.FromArgb(40, 167, 69),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat
            };
            btnInstall.Click += BtnInstall_Click;
            this.Controls.Add(btnInstall);
        }

        private void BtnInstall_Click(object sender, EventArgs e)
        {
            string targetDir = txtPath.Text.Trim();
            if (string.IsNullOrEmpty(targetDir)) return;

            btnInstall.Enabled = false;
            progressBar.Visible = true;
            progressBar.Value = 20;
            lblStatus.Text = "Installing files...";

            try
            {
                Directory.CreateDirectory(targetDir);
                string sourceDir = AppDomain.CurrentDomain.BaseDirectory;

                // Copy all application files to target installation directory
                CopyDirectory(sourceDir, targetDir);

                progressBar.Value = 70;
                lblStatus.Text = "Creating shortcuts...";

                string exePath = Path.Combine(targetDir, "PFA-Vehicle-Tracker.exe");

                if (chkDesktopShortcut.Checked)
                {
                    try
                    {
                        string desktopPath = Environment.GetFolderPath(Environment.SpecialFolder.DesktopDirectory);
                        string shortcutPath = Path.Combine(desktopPath, "PFA Vehicle Maintenance Tracker.lnk");
                        Type shellType = Type.GetTypeFromCLSID(new Guid("72C24DD5-D70A-438B-8A42-98424B88AFB8"));
                        if (shellType != null)
                        {
                            dynamic shell = Activator.CreateInstance(shellType);
                            dynamic shortcut = shell.CreateShortcut(shortcutPath);
                            shortcut.TargetPath = exePath;
                            shortcut.WorkingDirectory = targetDir;
                            shortcut.Description = "PFA Vehicle Maintenance Tracker";
                            shortcut.IconLocation = exePath + ",0";
                            shortcut.Save();
                        }
                    }
                    catch { }
                }

                progressBar.Value = 100;
                lblStatus.Text = "Installation Completed Successfully!";

                MessageBox.Show("PFA Vehicle Maintenance Tracker has been installed successfully!\n\nYou can now run it anytime offline from your PC.", "Installation Complete", MessageBoxButtons.OK, MessageBoxIcon.Information);

                if (chkLaunchNow.Checked && File.Exists(exePath))
                {
                    Process.Start(new ProcessStartInfo
                    {
                        FileName = exePath,
                        WorkingDirectory = targetDir
                    });
                }

                this.Close();
            }
            catch (Exception ex)
            {
                MessageBox.Show("Installation Error: " + ex.Message, "Error", MessageBoxButtons.OK, MessageBoxIcon.Error);
                btnInstall.Enabled = true;
            }
        }

        private void CopyDirectory(string source, string destination)
        {
            Directory.CreateDirectory(destination);

            foreach (string file in Directory.GetFiles(source))
            {
                string fileName = Path.GetFileName(file);
                if (fileName.Equals("PFA-Vehicle-Tracker-Setup.exe", StringComparison.OrdinalIgnoreCase)) continue;
                if (fileName.Equals("installer.cs", StringComparison.OrdinalIgnoreCase)) continue;
                if (fileName.EndsWith(".zip", StringComparison.OrdinalIgnoreCase)) continue;

                File.Copy(file, Path.Combine(destination, fileName), true);
            }

            foreach (string dir in Directory.GetDirectories(source))
            {
                string dirName = Path.GetFileName(dir);
                if (dirName.Equals("node_modules", StringComparison.OrdinalIgnoreCase)) continue;
                if (dirName.Equals("dist", StringComparison.OrdinalIgnoreCase)) continue;
                if (dirName.Equals(".git", StringComparison.OrdinalIgnoreCase)) continue;

                CopyDirectory(dir, Path.Combine(destination, dirName));
            }
        }

        [STAThread]
        static void Main()
        {
            Application.EnableVisualStyles();
            Application.SetCompatibleTextRenderingDefault(false);
            Application.Run(new SetupForm());
        }
    }
}
