<?php
header('Content-Type: text/plain');

$dir = __DIR__;
$dir = str_replace('/', '\\', $dir);

// Berkas-berkas yang akan dimasukkan ke dalam SFX Installer
$files = [
    'MKDC_Fingerprint_Bridge.exe',
    'config.json',
    'start.bat',
    'app.ico',
    'README.md'
];

echo "1. Membaca dan mengodekan berkas ke Base64...\n";
$filesBase64 = [];
foreach ($files as $f) {
    $filePath = $dir . '\\' . $f;
    if (!file_exists($filePath)) {
        die("[ERROR] Berkas $f tidak ditemukan di $dir! Pastikan sudah dikompilasi terlebih dahulu.\n");
    }
    $content = file_get_contents($filePath);
    $filesBase64[$f] = base64_encode($content);
    echo "   - $f: " . strlen($filesBase64[$f]) . " karakter Base64\n";
}

echo "\n2. Menyusun kode sumber InstallerApp.cs...\n";

// Bangun dictionary C# untuk file embedded
$dictEntries = "";
foreach ($filesBase64 as $fname => $b64) {
    $dictEntries .= "            files[\"{$fname}\"] = \"{$b64}\";\n";
}

$csharpCode = <<<CSHARP
using System;
using System.Collections.Generic;
using System.Drawing;
using System.Diagnostics;
using System.IO;
using System.Windows.Forms;
using Microsoft.Win32;

namespace MKDCFingerprintBridgeInstaller
{
    public static class EmbeddedFiles
    {
        private static Dictionary<string, string> files = new Dictionary<string, string>();

        static EmbeddedFiles()
        {
{$dictEntries}
        }

        public static string GetFile(string name)
        {
            if (files.ContainsKey(name)) return files[name];
            return "";
        }

        public static IEnumerable<string> GetAllFileNames()
        {
            return files.Keys;
        }
    }

    public class InstallerForm : Form
    {
        private Panel panelHeader;
        private PictureBox picLogo;
        private Label lblHeaderTitle;
        private Label lblHeaderSub;

        private Label lblPathTitle;
        private TextBox txtInstallPath;
        private Button btnBrowse;

        private GroupBox grpOptions;
        private CheckBox chkDesktopShortcut;
        private CheckBox chkStartMenuShortcut;
        private CheckBox chkAutoStartWindows;
        private CheckBox chkRunAfterInstall;

        private ProgressBar progressBar;
        private Label lblStatus;

        private Button btnInstall;
        private Button btnCancel;

        private string defaultTargetDir = @"C:\MKDC_Fingerprint_Bridge";

        [STAThread]
        public static void Main()
        {
            Application.EnableVisualStyles();
            Application.SetCompatibleTextRenderingDefault(false);
            Application.Run(new InstallerForm());
        }

        public InstallerForm()
        {
            InitializeComponent();
        }

        private void InitializeComponent()
        {
            this.Text = "MKDC Fingerprint Bridge Setup v1.0";
            this.Size = new Size(580, 460);
            this.StartPosition = FormStartPosition.CenterScreen;
            this.FormBorderStyle = FormBorderStyle.FixedDialog;
            this.MaximizeBox = false;
            this.Font = new Font("Segoe UI", 9.5F, FontStyle.Regular, GraphicsUnit.Point);
            this.BackColor = Color.FromArgb(248, 250, 252);

            try
            {
                byte[] iconBytes = Convert.FromBase64String(EmbeddedFiles.GetFile("app.ico"));
                using (MemoryStream ms = new MemoryStream(iconBytes))
                {
                    this.Icon = new Icon(ms);
                }
            }
            catch
            {
                this.Icon = SystemIcons.Application;
            }

            // Header Panel
            panelHeader = new Panel();
            panelHeader.Dock = DockStyle.Top;
            panelHeader.Height = 80;
            panelHeader.BackColor = Color.FromArgb(30, 41, 59); // Dark Slate

            picLogo = new PictureBox();
            picLogo.Size = new Size(54, 54);
            picLogo.Location = new Point(16, 13);
            picLogo.SizeMode = PictureBoxSizeMode.Zoom;
            try
            {
                byte[] iconBytes = Convert.FromBase64String(EmbeddedFiles.GetFile("app.ico"));
                using (MemoryStream ms = new MemoryStream(iconBytes))
                {
                    picLogo.Image = new Icon(ms, 48, 48).ToBitmap();
                }
            }
            catch {}

            lblHeaderTitle = new Label();
            lblHeaderTitle.Text = "Pemasangan MKDC Fingerprint Bridge";
            lblHeaderTitle.Font = new Font("Segoe UI", 13.5F, FontStyle.Bold);
            lblHeaderTitle.ForeColor = Color.White;
            lblHeaderTitle.AutoSize = true;
            lblHeaderTitle.Location = new Point(80, 15);

            lblHeaderSub = new Label();
            lblHeaderSub.Text = "Instalasi Service Bridge Mesin Sidik Jari & API Server MKDC";
            lblHeaderSub.Font = new Font("Segoe UI", 9F, FontStyle.Regular);
            lblHeaderSub.ForeColor = Color.FromArgb(148, 163, 184);
            lblHeaderSub.AutoSize = true;
            lblHeaderSub.Location = new Point(82, 44);

            panelHeader.Controls.Add(picLogo);
            panelHeader.Controls.Add(lblHeaderTitle);
            panelHeader.Controls.Add(lblHeaderSub);

            // Path Installation Card
            lblPathTitle = new Label();
            lblPathTitle.Text = "Folder Lokasi Instalasi:";
            lblPathTitle.Font = new Font("Segoe UI", 9.5F, FontStyle.Bold);
            lblPathTitle.Location = new Point(20, 100);
            lblPathTitle.AutoSize = true;

            txtInstallPath = new TextBox();
            txtInstallPath.Text = defaultTargetDir;
            txtInstallPath.Location = new Point(22, 125);
            txtInstallPath.Size = new Size(420, 27);

            btnBrowse = new Button();
            btnBrowse.Text = "Cari...";
            btnBrowse.Location = new Point(452, 124);
            btnBrowse.Size = new Size(90, 29);
            btnBrowse.Click += (s, e) => {
                FolderBrowserDialog fbd = new FolderBrowserDialog();
                fbd.Description = "Pilih folder tujuan instalasi Fingerprint Bridge:";
                if (fbd.ShowDialog() == DialogResult.OK)
                {
                    txtInstallPath.Text = fbd.SelectedPath;
                }
            };

            // Options GroupBox
            grpOptions = new GroupBox();
            grpOptions.Text = " Opsi Tambahan ";
            grpOptions.Font = new Font("Segoe UI", 9.5F, FontStyle.Bold);
            grpOptions.Location = new Point(22, 165);
            grpOptions.Size = new Size(520, 145);

            chkDesktopShortcut = new CheckBox();
            chkDesktopShortcut.Text = "Buat Shortcut di Desktop (dengan Icon Kustom)";
            chkDesktopShortcut.Checked = true;
            chkDesktopShortcut.Font = new Font("Segoe UI", 9.5F, FontStyle.Regular);
            chkDesktopShortcut.Location = new Point(16, 25);
            chkDesktopShortcut.AutoSize = true;

            chkStartMenuShortcut = new CheckBox();
            chkStartMenuShortcut.Text = "Buat Shortcut di Start Menu Windows";
            chkStartMenuShortcut.Checked = true;
            chkStartMenuShortcut.Font = new Font("Segoe UI", 9.5F, FontStyle.Regular);
            chkStartMenuShortcut.Location = new Point(16, 52);
            chkStartMenuShortcut.AutoSize = true;

            chkAutoStartWindows = new CheckBox();
            chkAutoStartWindows.Text = "Jalankan otomatis saat Windows Startup (Background System Tray)";
            chkAutoStartWindows.Checked = true;
            chkAutoStartWindows.Font = new Font("Segoe UI", 9.5F, FontStyle.Regular);
            chkAutoStartWindows.Location = new Point(16, 79);
            chkAutoStartWindows.AutoSize = true;

            chkRunAfterInstall = new CheckBox();
            chkRunAfterInstall.Text = "Langsung jalankan MKDC Fingerprint Bridge setelah selesai";
            chkRunAfterInstall.Checked = true;
            chkRunAfterInstall.Font = new Font("Segoe UI", 9.5F, FontStyle.Regular);
            chkRunAfterInstall.Location = new Point(16, 106);
            chkRunAfterInstall.AutoSize = true;

            grpOptions.Controls.Add(chkDesktopShortcut);
            grpOptions.Controls.Add(chkStartMenuShortcut);
            grpOptions.Controls.Add(chkAutoStartWindows);
            grpOptions.Controls.Add(chkRunAfterInstall);

            // Progress & Status
            lblStatus = new Label();
            lblStatus.Text = "Siap untuk menginstal.";
            lblStatus.Location = new Point(22, 320);
            lblStatus.AutoSize = true;

            progressBar = new ProgressBar();
            progressBar.Location = new Point(22, 342);
            progressBar.Size = new Size(520, 20);

            // Bottom Buttons
            btnInstall = new Button();
            btnInstall.Text = "📦 Pasang Sekarang";
            btnInstall.Font = new Font("Segoe UI", 10F, FontStyle.Bold);
            btnInstall.BackColor = Color.FromArgb(37, 99, 235); // Blue-600
            btnInstall.ForeColor = Color.White;
            btnInstall.FlatStyle = FlatStyle.Flat;
            btnInstall.FlatAppearance.BorderSize = 0;
            btnInstall.Size = new Size(160, 36);
            btnInstall.Location = new Point(262, 375);
            btnInstall.Cursor = Cursors.Hand;
            btnInstall.Click += (s, e) => StartInstallation();

            btnCancel = new Button();
            btnCancel.Text = "Batal";
            btnCancel.Size = new Size(100, 36);
            btnCancel.Location = new Point(442, 375);
            btnCancel.Click += (s, e) => this.Close();

            this.Controls.Add(panelHeader);
            this.Controls.Add(lblPathTitle);
            this.Controls.Add(txtInstallPath);
            this.Controls.Add(btnBrowse);
            this.Controls.Add(grpOptions);
            this.Controls.Add(lblStatus);
            this.Controls.Add(progressBar);
            this.Controls.Add(btnInstall);
            this.Controls.Add(btnCancel);
        }

        private void StartInstallation()
        {
            string targetDir = txtInstallPath.Text.Trim();
            if (string.IsNullOrEmpty(targetDir))
            {
                MessageBox.Show("Silakan tentukan folder tujuan instalasi.", "Error", MessageBoxButtons.OK, MessageBoxIcon.Warning);
                return;
            }

            btnInstall.Enabled = false;
            btnBrowse.Enabled = false;
            txtInstallPath.Enabled = false;
            grpOptions.Enabled = false;

            try
            {
                lblStatus.Text = "Membuat folder instalasi...";
                progressBar.Value = 20;
                if (!Directory.Exists(targetDir))
                {
                    Directory.CreateDirectory(targetDir);
                }

                lblStatus.Text = "Mengekstrak berkas aplikasi...";
                progressBar.Value = 50;

                foreach (string f in EmbeddedFiles.GetAllFileNames())
                {
                    string b64 = EmbeddedFiles.GetFile(f);
                    if (!string.IsNullOrEmpty(b64))
                    {
                        byte[] bytes = Convert.FromBase64String(b64);
                        string destPath = Path.Combine(targetDir, f);
                        // Jangan overwrite config jika sudah ada setting kustom pengguna sebelumnya
                        if (f == "config.json" && File.Exists(destPath))
                        {
                            continue;
                        }
                        File.WriteAllBytes(destPath, bytes);
                    }
                }

                lblStatus.Text = "Membuat pintasan (shortcut)...";
                progressBar.Value = 75;

                string targetExe = Path.Combine(targetDir, "MKDC_Fingerprint_Bridge.exe");
                string targetIcon = Path.Combine(targetDir, "app.ico");

                if (chkDesktopShortcut.Checked)
                {
                    string desktopFolder = Environment.GetFolderPath(Environment.SpecialFolder.DesktopDirectory);
                    string shortcutPath = Path.Combine(desktopFolder, "MKDC Fingerprint Bridge.lnk");
                    CreateShortcut(shortcutPath, targetExe, targetDir, targetIcon, "MKDC Fingerprint Bridge Desktop App");
                }

                if (chkStartMenuShortcut.Checked)
                {
                    string startMenuFolder = Path.Combine(Environment.GetFolderPath(Environment.SpecialFolder.Programs), "MKDC Fingerprint Bridge");
                    if (!Directory.Exists(startMenuFolder)) Directory.CreateDirectory(startMenuFolder);

                    string shortcutPath = Path.Combine(startMenuFolder, "MKDC Fingerprint Bridge.lnk");
                    CreateShortcut(shortcutPath, targetExe, targetDir, targetIcon, "MKDC Fingerprint Bridge Desktop App");
                }

                if (chkAutoStartWindows.Checked)
                {
                    lblStatus.Text = "Mengonfigurasi Windows Startup...";
                    try
                    {
                        RegistryKey rk = Registry.CurrentUser.OpenSubKey(@"SOFTWARE\Microsoft\Windows\CurrentVersion\Run", true);
                        if (rk != null)
                        {
                            rk.SetValue("MKDCFingerprintBridge", "\"" + targetExe + "\"");
                            rk.Close();
                        }
                    }
                    catch {}
                }

                progressBar.Value = 100;
                lblStatus.Text = "Instalasi berhasil selesai!";

                MessageBox.Show("Instalasi MKDC Fingerprint Bridge berhasil selesai!\\n\\nShortcut telah dibuat di Desktop dan Start Menu dengan Icon Kustom.",
                    "Instalasi Berhasil", MessageBoxButtons.OK, MessageBoxIcon.Information);

                if (chkRunAfterInstall.Checked && File.Exists(targetExe))
                {
                    Process.Start(new ProcessStartInfo() {
                        FileName = targetExe,
                        WorkingDirectory = targetDir
                    });
                }

                this.Close();
            }
            catch (Exception ex)
            {
                MessageBox.Show("Gagal melakukan instalasi: " + ex.Message, "Error Instalasi", MessageBoxButtons.OK, MessageBoxIcon.Error);
                btnInstall.Enabled = true;
                grpOptions.Enabled = true;
            }
        }

        private void CreateShortcut(string shortcutPath, string targetPath, string workingDir, string iconPath, string description)
        {
            try
            {
                Type shellType = Type.GetTypeFromProgID("WScript.Shell");
                dynamic shell = Activator.CreateInstance(shellType);
                dynamic shortcut = shell.CreateShortcut(shortcutPath);
                shortcut.TargetPath = targetPath;
                shortcut.WorkingDirectory = workingDir;
                shortcut.Description = description;
                if (File.Exists(iconPath))
                {
                    shortcut.IconLocation = iconPath + ",0";
                }
                shortcut.Save();
            }
            catch {}
        }
    }
}
CSHARP;

$csFile = $dir . '\\InstallerApp.cs';
file_put_contents($csFile, $csharpCode);
echo "   - Kode sumber InstallerApp.cs berhasil ditulis (" . strlen($csharpCode) . " bytes).\n";

echo "\n3. Mengompilasi InstallerApp.cs -> MKDC_Fingerprint_Bridge_Setup.exe...\n";

$cscPath = "C:\\Windows\\Microsoft.NET\\Framework64\\v4.0.30319\\csc.exe";
if (!file_exists($cscPath)) {
    $cscPath = "C:\\Windows\\Microsoft.NET\\Framework\\v4.0.30319\\csc.exe";
}

$outputExe = $dir . "\\MKDC_Fingerprint_Bridge_Setup.exe";
$icoFile   = $dir . "\\app.ico";

if (file_exists($outputExe)) @unlink($outputExe);

$cmd = "\"{$cscPath}\" /target:winexe /win32icon:\"{$icoFile}\" /out:\"{$outputExe}\" /r:System.dll,System.Drawing.dll,System.Windows.Forms.dll \"{$csFile}\" 2>&1";

exec($cmd, $outLines, $returnCode);
echo implode("\n", $outLines) . "\n";

if ($returnCode === 0 && file_exists($outputExe)) {
    echo "\n4. Menyalin berkas Setup ke direktori assets/downloads...\n";
    $targetDownload = dirname($dir) . "\\assets\\downloads\\MKDC_Fingerprint_Bridge_Setup.exe";
    @copy($outputExe, $targetDownload);

    if (file_exists($targetDownload)) {
        echo "   [BERHASIL] File setup tersalin ke: $targetDownload (" . filesize($targetDownload) . " bytes)\n";
    }
} else {
    echo "\n[GAGAL] Kompilasi installer mengalami error.\n";
}
