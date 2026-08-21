using System;
using System.Diagnostics;
using System.IO;
using System.Net;
using System.Net.Sockets;
using System.Threading;
using System.Windows.Forms;
using System.Drawing;

namespace PfaTrackerLauncher
{
    static class Program
    {
        private static Process phpProcess;
        private static NotifyIcon notifyIcon;
        private static int port;
        private static string appDir;

        [STAThread]
        static void Main()
        {
            Application.EnableVisualStyles();
            Application.SetCompatibleTextRenderingDefault(false);

            port = GetFreeTcpPort();
            appDir = AppDomain.CurrentDomain.BaseDirectory.TrimEnd(Path.DirectorySeparatorChar, Path.AltDirectorySeparatorChar);
            string phpExe = Path.Combine(appDir, "php-bin", "php.exe");
            string phpIni = Path.Combine(appDir, "php-bin", "php.ini");
            string extDir = Path.Combine(appDir, "php-bin", "ext");

            string args;
            if (File.Exists(phpExe))
            {
                args = string.Format("-c \"{0}\" -d extension_dir=\"{1}\" -S 127.0.0.1:{2} -t \"{3}\"", phpIni, extDir, port, appDir);
            }
            else
            {
                phpExe = "php";
                args = string.Format("-S 127.0.0.1:{0} -t \"{1}\"", port, appDir);
            }

            // Start PHP Built-in Web Server in background
            try
            {
                ProcessStartInfo psi = new ProcessStartInfo
                {
                    FileName = phpExe,
                    Arguments = args,
                    WorkingDirectory = appDir,
                    CreateNoWindow = true,
                    UseShellExecute = false,
                    WindowStyle = ProcessWindowStyle.Hidden
                };

                phpProcess = Process.Start(psi);
            }
            catch (Exception ex)
            {
                MessageBox.Show("Failed to start PHP backend: " + ex.Message, "Error", MessageBoxButtons.OK, MessageBoxIcon.Error);
                return;
            }

            // Wait briefly for server startup
            Thread.Sleep(800);

            // Open in browser
            string url = string.Format("http://127.0.0.1:{0}/login.php", port);
            Process.Start(new ProcessStartInfo
            {
                FileName = url,
                UseShellExecute = true
            });

            // Create System Tray Icon
            notifyIcon = new NotifyIcon();
            notifyIcon.Text = "PFA Vehicle Maintenance Tracker";
            notifyIcon.Icon = SystemIcons.Application;
            notifyIcon.Visible = true;

            ContextMenu menu = new ContextMenu();
            menu.MenuItems.Add("Open PFA Tracker", (s, e) => Process.Start(new ProcessStartInfo { FileName = url, UseShellExecute = true }));
            menu.MenuItems.Add("Open Data Folder", (s, e) => {
                string dataFolder = Path.Combine(appDir, "data");
                if (!Directory.Exists(dataFolder)) {
                    string appData = Environment.GetFolderPath(Environment.SpecialFolder.ApplicationData);
                    dataFolder = Path.Combine(appData, "PFA-Vehicle-Tracker", "data");
                }
                if (Directory.Exists(dataFolder)) {
                    Process.Start("explorer.exe", dataFolder);
                } else {
                    Directory.CreateDirectory(dataFolder);
                    Process.Start("explorer.exe", dataFolder);
                }
            });
            menu.MenuItems.Add("-");
            menu.MenuItems.Add("Exit App", (s, e) => {
                Cleanup();
                Application.Exit();
            });

            notifyIcon.ContextMenu = menu;
            notifyIcon.DoubleClick += (s, e) => Process.Start(new ProcessStartInfo { FileName = url, UseShellExecute = true });

            Application.ApplicationExit += (s, e) => Cleanup();
            Application.Run();
        }

        private static int GetFreeTcpPort(int preferredPort = 8991)
        {
            try
            {
                TcpListener test = new TcpListener(IPAddress.Loopback, preferredPort);
                test.Start();
                test.Stop();
                return preferredPort;
            }
            catch
            {
                TcpListener l = new TcpListener(IPAddress.Loopback, 0);
                l.Start();
                int p = ((IPEndPoint)l.LocalEndpoint).Port;
                l.Stop();
                return p;
            }
        }

        private static void Cleanup()
        {
            if (notifyIcon != null)
            {
                notifyIcon.Visible = false;
                notifyIcon.Dispose();
            }
            if (phpProcess != null && !phpProcess.HasExited)
            {
                try
                {
                    phpProcess.Kill();
                    phpProcess.Dispose();
                }
                catch { }
            }
        }
    }
}
