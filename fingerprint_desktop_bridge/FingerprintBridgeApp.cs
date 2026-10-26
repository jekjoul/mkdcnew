using System;
using System.Collections;
using System.Collections.Generic;
using System.Drawing;
using System.IO;
using System.Net;
using System.Text;
using System.Threading;
using System.Threading.Tasks;
using System.Windows.Forms;
using System.Web.Script.Serialization;

namespace MKDCFingerprintBridge
{
    // =========================================================================
    // MODEL DATA & KONFIGURASI
    // =========================================================================
    public class OperationResult
    {
        public bool Success { get; set; }
        public string Message { get; set; }

        public OperationResult(bool success, string message)
        {
            Success = success;
            Message = message;
        }
    }

    public class AppConfig
    {
        public string fservice_ip { get; set; }
        public int fservice_port { get; set; }
        public string device_sn { get; set; }
        public string api_env { get; set; } // "prod" atau "dev"
        public string api_dev_url { get; set; }
        public string api_prod_url { get; set; }
        public string api_token { get; set; }
        public bool auto_sync_active { get; set; }
        public int auto_sync_interval_minutes { get; set; }
        public string sync_mode { get; set; } // "all" atau "new"
        public bool minimize_to_tray { get; set; }
        public bool start_minimized { get; set; }

        public AppConfig()
        {
            fservice_ip = "127.0.0.1";
            fservice_port = 8081;
            device_sn = "616202024171114";
            api_env = "prod";
            api_dev_url = "http://localhost/mkdcnew/api/presensi";
            api_prod_url = "http://datacenter.miftahulkhoer.org/api/presensi";
            api_token = "MKDC_FINGERPRINT_SECRET_KEY_2026";
            auto_sync_active = true;
            auto_sync_interval_minutes = 5;
            sync_mode = "all";
            minimize_to_tray = true;
            start_minimized = false;
        }

        public string GetActiveApiBaseUrl()
        {
            string url = (api_env == "prod") ? api_prod_url : api_dev_url;
            url = url.TrimEnd('/');
            if (url.StartsWith("http://datacenter.miftahulkhoer.org", StringComparison.OrdinalIgnoreCase))
            {
                url = "https://" + url.Substring(7);
            }
            return url;
        }
    }

    public class UserRecord
    {
        public string Pin { get; set; }
        public string Name { get; set; }
        public string Password { get; set; }
        public string Rfid { get; set; }
        public int Privilege { get; set; } // 0 = User biasa, 14 = Administrator
        public int TemplateCount { get; set; }
    }

    public class LogRecord
    {
        public string sn { get; set; }
        public string pin { get; set; }
        public string scan_date { get; set; }
        public int verifymode { get; set; }
        public int iomode { get; set; }
        public int workcode { get; set; }
    }

    // =========================================================================
    // CLIENT FSERVICE (EASYLINK WEBSERVICE ENGINE)
    // =========================================================================
    public static class FServiceClient
    {
        private static readonly JavaScriptSerializer Json = new JavaScriptSerializer();

        public static string PostForm(string ip, int port, string endpoint, string postData, int timeoutSeconds = 25)
        {
            string url = string.Format("http://{0}:{1}/{2}", ip, port, endpoint.TrimStart('/'));
            byte[] bytes = Encoding.UTF8.GetBytes(postData);

            HttpWebRequest request = (HttpWebRequest)WebRequest.Create(url);
            request.Method = "POST";
            request.ContentType = "application/x-www-form-urlencoded";
            request.ContentLength = bytes.Length;
            request.Timeout = timeoutSeconds * 1000;
            request.ReadWriteTimeout = timeoutSeconds * 1000;
            request.KeepAlive = false;

            using (Stream reqStream = request.GetRequestStream())
            {
                reqStream.Write(bytes, 0, bytes.Length);
            }

            using (HttpWebResponse response = (HttpWebResponse)request.GetResponse())
            using (Stream resStream = response.GetResponseStream())
            using (StreamReader reader = new StreamReader(resStream, Encoding.UTF8))
            {
                return reader.ReadToEnd();
            }
        }

        public static Dictionary<string, object> GetDeviceInfo(string ip, int port, string sn)
        {
            string postData = "sn=" + Uri.EscapeDataString(sn);
            string raw = PostForm(ip, port, "dev/info", postData, 10);
            return Json.Deserialize<Dictionary<string, object>>(raw);
        }

        public static List<LogRecord> FetchScanlog(string ip, int port, string sn, string mode, Action<string> logCallback)
        {
            string endpoint = (mode == "new") ? "scanlog/new" : "scanlog/all/paging";
            Dictionary<string, LogRecord> uniqueLogs = new Dictionary<string, LogRecord>();
            int limit = 500;
            int page = 0;
            int maxPages = 300;
            bool hasSession = true;

            while (hasSession && page < maxPages)
            {
                page++;
                string postData = string.Format("sn={0}&limit={1}", Uri.EscapeDataString(sn), limit);
                string response;
                try
                {
                    response = PostForm(ip, port, endpoint, postData, 30);
                }
                catch (Exception ex)
                {
                    if (logCallback != null) logCallback("Error WebService FService: " + ex.Message);
                    break;
                }

                if (string.IsNullOrEmpty(response)) break;

                Dictionary<string, object> dict = null;
                try
                {
                    dict = Json.Deserialize<Dictionary<string, object>>(response);
                }
                catch { }

                ArrayList entries = null;
                if (dict != null)
                {
                    if (dict.ContainsKey("Data") && dict["Data"] is ArrayList) entries = (ArrayList)dict["Data"];
                    else if (dict.ContainsKey("data") && dict["data"] is ArrayList) entries = (ArrayList)dict["data"];
                }

                if (entries != null && entries.Count > 0)
                {
                    int beforeCount = uniqueLogs.Count;
                    foreach (object item in entries)
                    {
                        if (item is Dictionary<string, object>)
                        {
                            Dictionary<string, object> d = (Dictionary<string, object>)item;
                            string pin = GetString(d, "PIN", "pin", "user_id");
                            string scanDate = GetString(d, "ScanDate", "scan_date", "date");

                            if (!string.IsNullOrEmpty(pin) && pin != "0" && !string.IsNullOrEmpty(scanDate))
                            {
                                string key = pin + "_" + scanDate;
                                if (!uniqueLogs.ContainsKey(key))
                                {
                                    LogRecord rec = new LogRecord();
                                    rec.sn = sn;
                                    rec.pin = pin;
                                    rec.scan_date = scanDate;
                                    rec.verifymode = GetInt(d, 1, "VerifyMode", "verifymode");
                                    rec.iomode = GetInt(d, 0, "IOMode", "iomode");
                                    rec.workcode = GetInt(d, 0, "WorkCode", "workcode");
                                    uniqueLogs[key] = rec;
                                }
                            }
                        }
                    }

                    if (uniqueLogs.Count == beforeCount)
                    {
                        hasSession = false;
                        break;
                    }

                    if (mode == "new")
                    {
                        hasSession = false;
                        break;
                    }

                    // Periksa IsSession
                    if (dict != null)
                    {
                        object isSess = null;
                        if (dict.ContainsKey("IsSession")) isSess = dict["IsSession"];
                        else if (dict.ContainsKey("is_session")) isSess = dict["is_session"];

                        if (isSess != null)
                        {
                            string sessStr = isSess.ToString().ToLower();
                            hasSession = (sessStr == "true" || sessStr == "1");
                        }
                        else
                        {
                            hasSession = false;
                        }
                    }
                }
                else
                {
                    hasSession = false;
                }
            }

            return new List<LogRecord>(uniqueLogs.Values);
        }

        public static List<UserRecord> FetchUsers(string ip, int port, string sn, Action<string> logCallback)
        {
            Dictionary<string, UserRecord> userMap = new Dictionary<string, UserRecord>();
            int limit = 1; // FService EasyLink wajib limit 1 untuk paging user lengkap
            int page = 0;
            int maxPages = 5000;
            bool hasSession = true;

            while (hasSession && page < maxPages)
            {
                page++;
                string postData = string.Format("sn={0}&limit={1}", Uri.EscapeDataString(sn), limit);
                string response;
                try
                {
                    response = PostForm(ip, port, "user/all/paging", postData, 25);
                }
                catch (Exception ex)
                {
                    if (logCallback != null) logCallback("Error penarikan user FService: " + ex.Message);
                    break;
                }

                if (string.IsNullOrEmpty(response)) break;

                Dictionary<string, object> dict = null;
                try
                {
                    dict = Json.Deserialize<Dictionary<string, object>>(response);
                }
                catch { }

                ArrayList entries = null;
                if (dict != null)
                {
                    if (dict.ContainsKey("Data") && dict["Data"] is ArrayList) entries = (ArrayList)dict["Data"];
                    else if (dict.ContainsKey("data") && dict["data"] is ArrayList) entries = (ArrayList)dict["data"];
                    else if (dict.ContainsKey("users") && dict["users"] is ArrayList) entries = (ArrayList)dict["users"];
                }

                if (entries != null && entries.Count > 0)
                {
                    foreach (object item in entries)
                    {
                        if (item is Dictionary<string, object>)
                        {
                            Dictionary<string, object> d = (Dictionary<string, object>)item;
                            string pin = GetString(d, "PIN", "pin", "user_id");
                            if (string.IsNullOrEmpty(pin) || pin == "0") continue;

                            string name = GetString(d, "Name", "name", "nama");
                            string pwd = GetString(d, "Password", "pwd", "password");
                            string rfid = GetString(d, "RFID", "rfid", "card");
                            int priv = GetInt(d, 0, "Privilege", "privilege");

                            int tmplCount = 0;
                            if (d.ContainsKey("Template") && d["Template"] is ArrayList)
                            {
                                tmplCount = ((ArrayList)d["Template"]).Count;
                            }

                            if (!userMap.ContainsKey(pin))
                            {
                                UserRecord u = new UserRecord();
                                u.Pin = pin;
                                u.Name = name;
                                u.Password = pwd;
                                u.Rfid = rfid;
                                u.Privilege = priv;
                                u.TemplateCount = tmplCount;
                                userMap[pin] = u;
                            }
                            else
                            {
                                if (!string.IsNullOrEmpty(name)) userMap[pin].Name = name;
                                if (tmplCount > 0) userMap[pin].TemplateCount += tmplCount;
                            }
                        }
                    }

                    // Evaluasi IsSession
                    if (dict != null)
                    {
                        object isSess = null;
                        if (dict.ContainsKey("IsSession")) isSess = dict["IsSession"];
                        else if (dict.ContainsKey("is_session")) isSess = dict["is_session"];

                        if (isSess != null)
                        {
                            string sessStr = isSess.ToString().ToLower();
                            hasSession = (sessStr == "true" || sessStr == "1");
                        }
                        else
                        {
                            hasSession = false;
                        }
                    }
                }
                else
                {
                    hasSession = false;
                }
            }

            return new List<UserRecord>(userMap.Values);
        }

        public static OperationResult SetUser(string ip, int port, string sn, string pin, string name, string pwd, string rfid, int priv)
        {
            try
            {
                // Format: sn=...&pin=...&nama=...&pwd=...&rfid=...&priv=...
                // Nama dibatasi maksimal 15 karakter sesuai spesifikasi mesin EasyLink
                string safeName = name.Trim();
                if (safeName.Length > 15) safeName = safeName.Substring(0, 15);

                string postData = string.Format("sn={0}&pin={1}&nama={2}&pwd={3}&rfid={4}&priv={5}",
                    Uri.EscapeDataString(sn),
                    Uri.EscapeDataString(pin),
                    Uri.EscapeDataString(safeName),
                    Uri.EscapeDataString(pwd ?? ""),
                    Uri.EscapeDataString(rfid ?? ""),
                    priv);

                string response = PostForm(ip, port, "user/set", postData, 15);
                Dictionary<string, object> dict = Json.Deserialize<Dictionary<string, object>>(response);

                if (dict != null && dict.ContainsKey("Result"))
                {
                    bool res = Convert.ToBoolean(dict["Result"]);
                    if (res)
                    {
                        return new OperationResult(true, string.Format("Pengguna PIN {0} ({1}) berhasil diperbarui ke mesin.", pin, safeName));
                    }
                }

                return new OperationResult(false, "Mesin merespons gagal: " + response);
            }
            catch (Exception ex)
            {
                return new OperationResult(false, "Gagal menghubungi FService: " + ex.Message);
            }
        }

        private static string GetString(Dictionary<string, object> dict, params string[] keys)
        {
            foreach (string k in keys)
            {
                if (dict.ContainsKey(k) && dict[k] != null)
                {
                    return dict[k].ToString().Trim();
                }
            }
            return "";
        }

        private static int GetInt(Dictionary<string, object> dict, int defVal, params string[] keys)
        {
            foreach (string k in keys)
            {
                if (dict.ContainsKey(k) && dict[k] != null)
                {
                    int v;
                    if (int.TryParse(dict[k].ToString(), out v)) return v;
                }
            }
            return defVal;
        }
    }

    // =========================================================================
    // CLIENT API MKDC
    // =========================================================================
    public static class MkdcApiClient
    {
        private static readonly JavaScriptSerializer Json = new JavaScriptSerializer();

        public static void EnsureSecurityProtocol()
        {
            try
            {
                // Aktifkan TLS 1.2 (3072), TLS 1.1 (768), TLS 1.0 (192), dan TLS 1.3 (12288) jika didukung OS
                ServicePointManager.SecurityProtocol = (SecurityProtocolType)3072
                                                     | (SecurityProtocolType)768
                                                     | (SecurityProtocolType)192
                                                     | (SecurityProtocolType)12288;
            }
            catch
            {
                try
                {
                    ServicePointManager.SecurityProtocol = (SecurityProtocolType)3072
                                                         | (SecurityProtocolType)768
                                                         | (SecurityProtocolType)192;
                }
                catch { }
            }

            ServicePointManager.ServerCertificateValidationCallback = delegate { return true; };
            ServicePointManager.Expect100Continue = false;
        }

        public static Dictionary<string, object> SendLogsToMkdc(string baseApiUrl, string token, List<LogRecord> logs)
        {
            EnsureSecurityProtocol();
            string syncUrl = baseApiUrl.TrimEnd('/') + "/sync";

            Dictionary<string, object> payload = new Dictionary<string, object>();
            payload["token"] = token;
            payload["logs"] = logs;

            string jsonPayload = Json.Serialize(payload);
            byte[] bytes = Encoding.UTF8.GetBytes(jsonPayload);

            HttpWebRequest request = (HttpWebRequest)WebRequest.Create(syncUrl);
            request.Method = "POST";
            request.ContentType = "application/json";
            request.UserAgent = "Mozilla/5.0 (Windows NT 10.0; Win64; x64) MKDC-Fingerprint-Bridge/1.0";
            request.AllowAutoRedirect = true;
            request.ContentLength = bytes.Length;
            request.Timeout = 40000;
            request.KeepAlive = false;

            using (Stream reqStream = request.GetRequestStream())
            {
                reqStream.Write(bytes, 0, bytes.Length);
            }

            using (HttpWebResponse response = (HttpWebResponse)request.GetResponse())
            using (Stream resStream = response.GetResponseStream())
            using (StreamReader reader = new StreamReader(resStream, Encoding.UTF8))
            {
                string resText = reader.ReadToEnd();
                return Json.Deserialize<Dictionary<string, object>>(resText);
            }
        }

        public static OperationResult TestConnection(string baseApiUrl, string token)
        {
            EnsureSecurityProtocol();
            try
            {
                string testUrl = string.Format("{0}/active_students?token={1}", baseApiUrl.TrimEnd('/'), Uri.EscapeDataString(token));
                HttpWebRequest request = (HttpWebRequest)WebRequest.Create(testUrl);
                request.Method = "GET";
                request.UserAgent = "Mozilla/5.0 (Windows NT 10.0; Win64; x64) MKDC-Fingerprint-Bridge/1.0";
                request.AllowAutoRedirect = true;
                request.Timeout = 12000;

                using (HttpWebResponse response = (HttpWebResponse)request.GetResponse())
                {
                    if (response.StatusCode == HttpStatusCode.OK)
                    {
                        return new OperationResult(true, "Terhubung dengan sukses ke Server API MKDC (HTTP 200 OK via TLS 1.2).");
                    }
                    else
                    {
                        return new OperationResult(false, "Server MKDC merespons status: " + response.StatusCode);
                    }
                }
            }
            catch (Exception ex)
            {
                return new OperationResult(false, "Gagal terhubung ke API MKDC: " + ex.Message);
            }
        }
    }

    // =========================================================================
    // DIALOG FORM: EDIT PENGGUNA (EDIT ONLY - NO DELETE)
    // =========================================================================
    public class EditUserForm : Form
    {
        private TextBox txtPin;
        private TextBox txtName;
        private TextBox txtPwd;
        private TextBox txtRfid;
        private ComboBox cmbPrivilege;
        private Button btnSave;
        private Button btnCancel;
        private Label lblNotice;

        public UserRecord UserData { get; private set; }

        public EditUserForm(UserRecord user)
        {
            UserData = user;
            InitializeComponent();
            PopulateData();
        }

        private void InitializeComponent()
        {
            this.Text = "Edit Pengguna Mesin Sidik Jari";
            this.Size = new Size(460, 420);
            this.FormBorderStyle = FormBorderStyle.FixedDialog;
            this.StartPosition = FormStartPosition.CenterParent;
            this.MaximizeBox = false;
            this.MinimizeBox = false;
            this.BackColor = Color.FromArgb(248, 250, 252);
            this.Font = new Font("Segoe UI", 9.5F, FontStyle.Regular, GraphicsUnit.Point);

            Label lblHeader = new Label();
            lblHeader.Text = "Informasi Pengguna Mesin";
            lblHeader.Font = new Font("Segoe UI", 12F, FontStyle.Bold, GraphicsUnit.Point);
            lblHeader.ForeColor = Color.FromArgb(30, 41, 59);
            lblHeader.Location = new Point(24, 20);
            lblHeader.AutoSize = true;
            this.Controls.Add(lblHeader);

            Label lblSub = new Label();
            lblSub.Text = "Perubahan akan langsung dikirimkan ke mesin melalui FService.";
            lblSub.ForeColor = Color.FromArgb(100, 116, 139);
            lblSub.Location = new Point(24, 46);
            lblSub.AutoSize = true;
            this.Controls.Add(lblSub);

            // Group Form
            int curY = 85;

            // PIN
            Label lblP = new Label();
            lblP.Text = "PIN Pengguna (NIPD/NIY):";
            lblP.Location = new Point(24, curY);
            lblP.Size = new Size(160, 22);
            this.Controls.Add(lblP);

            txtPin = new TextBox();
            txtPin.Location = new Point(190, curY - 3);
            txtPin.Size = new Size(225, 26);
            txtPin.ReadOnly = true;
            txtPin.BackColor = Color.FromArgb(226, 232, 240);
            this.Controls.Add(txtPin);

            curY += 40;
            // NAMA
            Label lblN = new Label();
            lblN.Text = "Nama (Maks. 15 Karakter):";
            lblN.Location = new Point(24, curY);
            lblN.Size = new Size(160, 22);
            this.Controls.Add(lblN);

            txtName = new TextBox();
            txtName.Location = new Point(190, curY - 3);
            txtName.Size = new Size(225, 26);
            txtName.MaxLength = 15;
            this.Controls.Add(txtName);

            curY += 40;
            // HAK AKSES
            Label lblPr = new Label();
            lblPr.Text = "Hak Akses (Privilege):";
            lblPr.Location = new Point(24, curY);
            lblPr.Size = new Size(160, 22);
            this.Controls.Add(lblPr);

            cmbPrivilege = new ComboBox();
            cmbPrivilege.DropDownStyle = ComboBoxStyle.DropDownList;
            cmbPrivilege.Items.Add("0 - Pengguna Biasa (User)");
            cmbPrivilege.Items.Add("14 - Administrator Mesin");
            cmbPrivilege.Location = new Point(190, curY - 3);
            cmbPrivilege.Size = new Size(225, 26);
            this.Controls.Add(cmbPrivilege);

            curY += 40;
            // PASSWORD
            Label lblPw = new Label();
            lblPw.Text = "Password Mesin:";
            lblPw.Location = new Point(24, curY);
            lblPw.Size = new Size(160, 22);
            this.Controls.Add(lblPw);

            txtPwd = new TextBox();
            txtPwd.Location = new Point(190, curY - 3);
            txtPwd.Size = new Size(225, 26);
            txtPwd.PasswordChar = '*';
            this.Controls.Add(txtPwd);

            curY += 40;
            // RFID / CARD
            Label lblR = new Label();
            lblR.Text = "Nomor Kartu (RFID):";
            lblR.Location = new Point(24, curY);
            lblR.Size = new Size(160, 22);
            this.Controls.Add(lblR);

            txtRfid = new TextBox();
            txtRfid.Location = new Point(190, curY - 3);
            txtRfid.Size = new Size(225, 26);
            this.Controls.Add(txtRfid);

            curY += 45;
            lblNotice = new Label();
            lblNotice.Text = "ℹ Catatan: Penghapusan pengguna tidak diizinkan di aplikasi bridge.\n   Penghapusan hanya dapat dilakukan manual langsung pada mesin.";
            lblNotice.ForeColor = Color.FromArgb(180, 83, 9);
            lblNotice.Location = new Point(24, curY);
            lblNotice.Size = new Size(395, 36);
            this.Controls.Add(lblNotice);

            curY += 45;
            btnCancel = new Button();
            btnCancel.Text = "Batal";
            btnCancel.Location = new Point(230, curY);
            btnCancel.Size = new Size(85, 32);
            btnCancel.DialogResult = DialogResult.Cancel;
            this.Controls.Add(btnCancel);

            btnSave = new Button();
            btnSave.Text = "Simpan ke Mesin";
            btnSave.BackColor = Color.FromArgb(37, 99, 235);
            btnSave.ForeColor = Color.White;
            btnSave.FlatStyle = FlatStyle.Flat;
            btnSave.FlatAppearance.BorderSize = 0;
            btnSave.Location = new Point(325, curY);
            btnSave.Size = new Size(130, 32);
            btnSave.Click += BtnSave_Click;
            this.Controls.Add(btnSave);

            this.AcceptButton = btnSave;
            this.CancelButton = btnCancel;
        }

        private void PopulateData()
        {
            if (UserData != null)
            {
                txtPin.Text = UserData.Pin;
                txtName.Text = UserData.Name;
                txtPwd.Text = UserData.Password;
                txtRfid.Text = UserData.Rfid;
                cmbPrivilege.SelectedIndex = (UserData.Privilege == 14) ? 1 : 0;
            }
        }

        private void BtnSave_Click(object sender, EventArgs e)
        {
            string nama = txtName.Text.Trim();
            if (string.IsNullOrEmpty(nama))
            {
                MessageBox.Show("Nama pengguna tidak boleh kosong!", "Peringatan", MessageBoxButtons.OK, MessageBoxIcon.Warning);
                return;
            }

            UserData.Name = nama;
            UserData.Password = txtPwd.Text.Trim();
            UserData.Rfid = txtRfid.Text.Trim();
            UserData.Privilege = (cmbPrivilege.SelectedIndex == 1) ? 14 : 0;

            this.DialogResult = DialogResult.OK;
            this.Close();
        }
    }

    // =========================================================================
    // MAIN FORM APLIKASI DESKTOP
    // =========================================================================
    public class MainForm : Form
    {
        private AppConfig config;
        private string configPath;

        // UI Header
        private Panel panelHeader;
        private PictureBox picLogo;
        private Label lblAppTitle;
        private Label lblAppSubtitle;
        private Label lblBadgeStatusFService;
        private Label lblBadgeStatusMkdc;

        // Tab Container
        private TabControl tabMain;
        private TabPage tabLogs;
        private TabPage tabUsers;
        private TabPage tabSettings;

        // Tab Logs Controls
        private Button btnSyncNow;
        private ComboBox cmbSyncMode;
        private CheckBox chkAutoSync;
        private NumericUpDown numSyncInterval;
        private Label lblLastSync;
        private Label lblTotalSyncedToday;
        private RichTextBox txtLogMonitor;
        private Button btnClearMonitor;

        // Tab Users Controls
        private Button btnReloadUsers;
        private TextBox txtSearchUser;
        private DataGridView dgvUsers;
        private Button btnEditUser;
        private Label lblUserCountInfo;
        private List<UserRecord> loadedUsers = new List<UserRecord>();

        // Tab Settings Controls
        private TextBox txtFServiceIp;
        private NumericUpDown numFServicePort;
        private TextBox txtDeviceSn;
        private Button btnTestFService;

        private RadioButton rbEnvProd;
        private RadioButton rbEnvDev;
        private TextBox txtApiDevUrl;
        private TextBox txtApiProdUrl;
        private TextBox txtApiToken;
        private Button btnTestMkdcApi;

        private CheckBox chkMinimizeToTray;
        private Button btnSaveSettings;

        // System Tray & Timer
        private NotifyIcon trayIcon;
        private ContextMenuStrip trayMenu;
        private System.Windows.Forms.Timer autoSyncTimer;
        private int totalLogsSyncedToday = 0;
        private bool isSyncingInProgress = false;

        [STAThread]
        public static void Main()
        {
            MkdcApiClient.EnsureSecurityProtocol();
            Application.EnableVisualStyles();
            Application.SetCompatibleTextRenderingDefault(false);
            Application.Run(new MainForm());
        }

        public MainForm()
        {
            MkdcApiClient.EnsureSecurityProtocol();
            string appDir = AppDomain.CurrentDomain.BaseDirectory;
            configPath = Path.Combine(appDir, "config.json");
            LoadConfiguration();

            InitializeComponent();
            SetupTrayIcon();

            // Jalankan inisialisasi background status test
            this.Shown += (s, e) =>
            {
                AppendLog("Aplikasi MKDC Fingerprint Bridge v1.0 siap berjalan.");
                AppendLog(string.Format("Target FService: {0}:{1} | SN: {2}", config.fservice_ip, config.fservice_port, config.device_sn));
                AppendLog(string.Format("Target Server API MKDC: {0} ({1})", config.GetActiveApiBaseUrl(), config.api_env.ToUpper()));
                AppendLog("Kebijakan Keamanan: Fitur Hapus Log & Hapus User dinonaktifkan permanen.");

                // Test koneksi awal
                Task.Run(() => CheckAllConnections());

                // Start Timer jika auto sync aktif
                if (config.auto_sync_active)
                {
                    StartAutoSyncTimer();
                }

                if (config.start_minimized)
                {
                    MinimizeToTray(true);
                }
            };
        }

        private void LoadConfiguration()
        {
            try
            {
                if (File.Exists(configPath))
                {
                    string json = File.ReadAllText(configPath);
                    JavaScriptSerializer ser = new JavaScriptSerializer();
                    config = ser.Deserialize<AppConfig>(json) ?? new AppConfig();
                }
                else
                {
                    config = new AppConfig();
                    SaveConfiguration();
                }
            }
            catch (Exception ex)
            {
                config = new AppConfig();
                MessageBox.Show("Gagal memuat config.json, menggunakan konfigurasi default: " + ex.Message, "Info", MessageBoxButtons.OK, MessageBoxIcon.Information);
            }
        }

        private void SaveConfiguration()
        {
            try
            {
                JavaScriptSerializer ser = new JavaScriptSerializer();
                string json = ser.Serialize(config);
                File.WriteAllText(configPath, json);
            }
            catch (Exception ex)
            {
                MessageBox.Show("Gagal menyimpan config.json: " + ex.Message, "Kesalahan", MessageBoxButtons.OK, MessageBoxIcon.Error);
            }
        }

        private void InitializeComponent()
        {
            this.Text = "MKDC Fingerprint Bridge - EasyLink & FService Edition";
            this.Size = new Size(880, 680);
            this.MinimumSize = new Size(820, 600);
            this.StartPosition = FormStartPosition.CenterScreen;
            this.BackColor = Color.FromArgb(248, 250, 252);
            this.Font = new Font("Segoe UI", 9.5F, FontStyle.Regular, GraphicsUnit.Point);

            string appDir = AppDomain.CurrentDomain.BaseDirectory;
            string iconPath = Path.Combine(appDir, "app.ico");
            if (File.Exists(iconPath))
            {
                try { this.Icon = new Icon(iconPath); } catch { }
            }

            // =================================================================
            // 1. PANEL HEADER
            // =================================================================
            panelHeader = new Panel();
            panelHeader.Dock = DockStyle.Top;
            panelHeader.Height = 85;
            panelHeader.BackColor = Color.FromArgb(30, 41, 59); // Slate-800
            panelHeader.Padding = new Padding(20, 15, 20, 15);

            picLogo = new PictureBox();
            picLogo.Size = new Size(54, 54);
            picLogo.Location = new Point(20, 15);
            picLogo.SizeMode = PictureBoxSizeMode.Zoom;
            if (File.Exists(iconPath))
            {
                try { picLogo.Image = new Icon(iconPath, 48, 48).ToBitmap(); } catch { }
            }
            panelHeader.Controls.Add(picLogo);

            lblAppTitle = new Label();
            lblAppTitle.Text = "MKDC FINGERPRINT BRIDGE";
            lblAppTitle.Font = new Font("Segoe UI", 13.5F, FontStyle.Bold, GraphicsUnit.Point);
            lblAppTitle.ForeColor = Color.White;
            lblAppTitle.Location = new Point(85, 16);
            lblAppTitle.AutoSize = true;
            panelHeader.Controls.Add(lblAppTitle);

            lblAppSubtitle = new Label();
            lblAppSubtitle.Text = "Jembatan Pengambilan Log & Manajemen Pengguna Mesin Sidik Jari via FService";
            lblAppSubtitle.Font = new Font("Segoe UI", 9.5F, FontStyle.Regular, GraphicsUnit.Point);
            lblAppSubtitle.ForeColor = Color.FromArgb(148, 163, 184); // Slate-400
            lblAppSubtitle.Location = new Point(86, 44);
            lblAppSubtitle.AutoSize = true;
            panelHeader.Controls.Add(lblAppSubtitle);

            // Badges Status di kanan atas
            lblBadgeStatusFService = new Label();
            lblBadgeStatusFService.Text = "● FService: Checking...";
            lblBadgeStatusFService.ForeColor = Color.FromArgb(253, 224, 71);
            lblBadgeStatusFService.BackColor = Color.FromArgb(15, 23, 42);
            lblBadgeStatusFService.Font = new Font("Segoe UI", 9F, FontStyle.Bold);
            lblBadgeStatusFService.Padding = new Padding(8, 4, 8, 4);
            lblBadgeStatusFService.Location = new Point(620, 18);
            lblBadgeStatusFService.AutoSize = true;
            panelHeader.Controls.Add(lblBadgeStatusFService);

            lblBadgeStatusMkdc = new Label();
            lblBadgeStatusMkdc.Text = "● MKDC API: Checking...";
            lblBadgeStatusMkdc.ForeColor = Color.FromArgb(253, 224, 71);
            lblBadgeStatusMkdc.BackColor = Color.FromArgb(15, 23, 42);
            lblBadgeStatusMkdc.Font = new Font("Segoe UI", 9F, FontStyle.Bold);
            lblBadgeStatusMkdc.Padding = new Padding(8, 4, 8, 4);
            lblBadgeStatusMkdc.Location = new Point(620, 46);
            lblBadgeStatusMkdc.AutoSize = true;
            panelHeader.Controls.Add(lblBadgeStatusMkdc);

            this.Controls.Add(panelHeader);

            // =================================================================
            // 2. TAB CONTROL UTAMA
            // =================================================================
            tabMain = new TabControl();
            tabMain.Dock = DockStyle.Fill;
            tabMain.Font = new Font("Segoe UI", 10F, FontStyle.Regular, GraphicsUnit.Point);
            tabMain.Padding = new Point(16, 8);

            tabLogs = new TabPage("  🕒 Log & Sinkronisasi Presensi  ");
            tabUsers = new TabPage("  👥 Manajemen Pengguna Mesin  ");
            tabSettings = new TabPage("  ⚙ Pengaturan & Koneksi API  ");

            BuildLogsTab();
            BuildUsersTab();
            BuildSettingsTab();

            tabMain.TabPages.Add(tabLogs);
            tabMain.TabPages.Add(tabUsers);
            tabMain.TabPages.Add(tabSettings);

            this.Controls.Add(tabMain);
            tabMain.BringToFront();

            // Resize alignment handler
            this.Resize += (s, e) =>
            {
                if (panelHeader != null)
                {
                    int rightEdge = this.ClientSize.Width - 20;
                    lblBadgeStatusFService.Location = new Point(rightEdge - lblBadgeStatusFService.Width, 18);
                    lblBadgeStatusMkdc.Location = new Point(rightEdge - lblBadgeStatusMkdc.Width, 46);
                }
            };
        }

        // =====================================================================
        // TAB 1: LOG & SINKRONISASI
        // =====================================================================
        private void BuildLogsTab()
        {
            tabLogs.BackColor = Color.FromArgb(248, 250, 252);

            // Panel Atas: Kontrol & Statistik
            Panel pnlTop = new Panel();
            pnlTop.Dock = DockStyle.Top;
            pnlTop.Height = 110;
            pnlTop.Padding = new Padding(15);
            pnlTop.BackColor = Color.White;

            btnSyncNow = new Button();
            btnSyncNow.Text = "▶  Tarik Log & Kirim ke MKDC";
            btnSyncNow.BackColor = Color.FromArgb(37, 99, 235);
            btnSyncNow.ForeColor = Color.White;
            btnSyncNow.FlatStyle = FlatStyle.Flat;
            btnSyncNow.FlatAppearance.BorderSize = 0;
            btnSyncNow.Font = new Font("Segoe UI", 10F, FontStyle.Bold);
            btnSyncNow.Size = new Size(240, 42);
            btnSyncNow.Location = new Point(15, 15);
            btnSyncNow.Click += async (s, e) => await ExecuteSyncProcess();
            pnlTop.Controls.Add(btnSyncNow);

            Label lblMode = new Label();
            lblMode.Text = "Mode:";
            lblMode.Location = new Point(265, 25);
            lblMode.AutoSize = true;
            pnlTop.Controls.Add(lblMode);

            cmbSyncMode = new ComboBox();
            cmbSyncMode.DropDownStyle = ComboBoxStyle.DropDownList;
            cmbSyncMode.Items.Add("Semua Log (All / Paging)");
            cmbSyncMode.Items.Add("Log Baru Saja (New)");
            cmbSyncMode.SelectedIndex = (config.sync_mode == "new") ? 1 : 0;
            cmbSyncMode.Location = new Point(315, 22);
            cmbSyncMode.Size = new Size(185, 28);
            cmbSyncMode.SelectedIndexChanged += (s, e) =>
            {
                config.sync_mode = (cmbSyncMode.SelectedIndex == 1) ? "new" : "all";
                SaveConfiguration();
            };
            pnlTop.Controls.Add(cmbSyncMode);

            // Baris kedua: Auto Sync Switch & Info
            chkAutoSync = new CheckBox();
            chkAutoSync.Text = "Auto-Sync setiap:";
            chkAutoSync.Checked = config.auto_sync_active;
            chkAutoSync.Location = new Point(18, 68);
            chkAutoSync.AutoSize = true;
            chkAutoSync.CheckedChanged += (s, e) =>
            {
                config.auto_sync_active = chkAutoSync.Checked;
                SaveConfiguration();
                if (config.auto_sync_active) StartAutoSyncTimer();
                else StopAutoSyncTimer();
            };
            pnlTop.Controls.Add(chkAutoSync);

            numSyncInterval = new NumericUpDown();
            numSyncInterval.Minimum = 1;
            numSyncInterval.Maximum = 120;
            numSyncInterval.Value = config.auto_sync_interval_minutes;
            numSyncInterval.Location = new Point(155, 66);
            numSyncInterval.Size = new Size(55, 25);
            numSyncInterval.ValueChanged += (s, e) =>
            {
                config.auto_sync_interval_minutes = (int)numSyncInterval.Value;
                SaveConfiguration();
                if (config.auto_sync_active) StartAutoSyncTimer();
            };
            pnlTop.Controls.Add(numSyncInterval);

            Label lblMenit = new Label();
            lblMenit.Text = "menit";
            lblMenit.Location = new Point(215, 68);
            lblMenit.AutoSize = true;
            pnlTop.Controls.Add(lblMenit);

            lblLastSync = new Label();
            lblLastSync.Text = "Terakhir Sync: Belum pernah";
            lblLastSync.ForeColor = Color.FromArgb(71, 85, 105);
            lblLastSync.Location = new Point(275, 68);
            lblLastSync.AutoSize = true;
            pnlTop.Controls.Add(lblLastSync);

            lblTotalSyncedToday = new Label();
            lblTotalSyncedToday.Text = "Total Terkirim Sesi Ini: 0 Data";
            lblTotalSyncedToday.Font = new Font("Segoe UI", 9.5F, FontStyle.Bold);
            lblTotalSyncedToday.ForeColor = Color.FromArgb(16, 185, 129); // Emerald-500
            lblTotalSyncedToday.Location = new Point(530, 24);
            lblTotalSyncedToday.AutoSize = true;
            pnlTop.Controls.Add(lblTotalSyncedToday);

            btnClearMonitor = new Button();
            btnClearMonitor.Text = "Bersihkan Tampilan Log";
            btnClearMonitor.Location = new Point(530, 63);
            btnClearMonitor.Size = new Size(180, 30);
            btnClearMonitor.Click += (s, e) => txtLogMonitor.Clear();
            pnlTop.Controls.Add(btnClearMonitor);

            tabLogs.Controls.Add(pnlTop);

            // Group Monitor
            GroupBox grpMonitor = new GroupBox();
            grpMonitor.Text = " Aktivitas Real-time & Riwayat Pengiriman ke MKDC ";
            grpMonitor.Dock = DockStyle.Fill;
            grpMonitor.Padding = new Padding(12);

            txtLogMonitor = new RichTextBox();
            txtLogMonitor.Dock = DockStyle.Fill;
            txtLogMonitor.ReadOnly = true;
            txtLogMonitor.BackColor = Color.FromArgb(15, 23, 42); // Slate-900 Dark Console
            txtLogMonitor.ForeColor = Color.FromArgb(226, 232, 240);
            txtLogMonitor.Font = new Font("Consolas", 9.5F, FontStyle.Regular);
            txtLogMonitor.BorderStyle = BorderStyle.None;
            grpMonitor.Controls.Add(txtLogMonitor);

            tabLogs.Controls.Add(grpMonitor);
            grpMonitor.BringToFront();
        }

        // =====================================================================
        // TAB 2: MANAJEMEN PENGGUNA MESIN (LIHAT & EDIT USER - NO DELETE)
        // =====================================================================
        private void BuildUsersTab()
        {
            tabUsers.BackColor = Color.FromArgb(248, 250, 252);

            // Toolbar Atas
            Panel pnlUserToolbar = new Panel();
            pnlUserToolbar.Dock = DockStyle.Top;
            pnlUserToolbar.Height = 100;
            pnlUserToolbar.Padding = new Padding(15, 10, 15, 10);
            pnlUserToolbar.BackColor = Color.White;

            btnReloadUsers = new Button();
            btnReloadUsers.Text = "🔄  Muat Ulang Pengguna dari Mesin";
            btnReloadUsers.BackColor = Color.FromArgb(15, 23, 42);
            btnReloadUsers.ForeColor = Color.White;
            btnReloadUsers.FlatStyle = FlatStyle.Flat;
            btnReloadUsers.FlatAppearance.BorderSize = 0;
            btnReloadUsers.Size = new Size(260, 34);
            btnReloadUsers.Location = new Point(15, 12);
            btnReloadUsers.Click += async (s, e) => await LoadUsersFromMachine();
            pnlUserToolbar.Controls.Add(btnReloadUsers);

            btnEditUser = new Button();
            btnEditUser.Text = "✏  Edit Pengguna Terpilih";
            btnEditUser.BackColor = Color.FromArgb(37, 99, 235);
            btnEditUser.ForeColor = Color.White;
            btnEditUser.FlatStyle = FlatStyle.Flat;
            btnEditUser.FlatAppearance.BorderSize = 0;
            btnEditUser.Size = new Size(180, 34);
            btnEditUser.Location = new Point(285, 12);
            btnEditUser.Click += (s, e) => EditSelectedUser();
            pnlUserToolbar.Controls.Add(btnEditUser);

            // Pencarian
            Label lblSearch = new Label();
            lblSearch.Text = "Cari (PIN / Nama):";
            lblSearch.Location = new Point(480, 18);
            lblSearch.AutoSize = true;
            pnlUserToolbar.Controls.Add(lblSearch);

            txtSearchUser = new TextBox();
            txtSearchUser.Location = new Point(600, 15);
            txtSearchUser.Size = new Size(190, 25);
            txtSearchUser.TextChanged += (s, e) => FilterUsersTable();
            pnlUserToolbar.Controls.Add(txtSearchUser);

            // Kebijakan Keamanan Banner
            Panel pnlSafety = new Panel();
            pnlSafety.Location = new Point(15, 55);
            pnlSafety.Size = new Size(800, 34);
            pnlSafety.BackColor = Color.FromArgb(254, 243, 199); // Amber-100

            Label lblSafetyText = new Label();
            lblSafetyText.Text = "🔒 Kebijakan Keamanan: Penghapusan user dinonaktifkan di aplikasi bridge. Penghapusan hanya dapat dilakukan manual langsung pada mesin.";
            lblSafetyText.ForeColor = Color.FromArgb(180, 83, 9); // Amber-800
            lblSafetyText.Font = new Font("Segoe UI", 9F, FontStyle.Bold);
            lblSafetyText.Location = new Point(10, 8);
            lblSafetyText.AutoSize = true;
            pnlSafety.Controls.Add(lblSafetyText);
            pnlUserToolbar.Controls.Add(pnlSafety);

            tabUsers.Controls.Add(pnlUserToolbar);

            // DataGridView User
            dgvUsers = new DataGridView();
            dgvUsers.Dock = DockStyle.Fill;
            dgvUsers.BackgroundColor = Color.White;
            dgvUsers.BorderStyle = BorderStyle.None;
            dgvUsers.ReadOnly = true;
            dgvUsers.SelectionMode = DataGridViewSelectionMode.FullRowSelect;
            dgvUsers.MultiSelect = false;
            dgvUsers.AllowUserToAddRows = false;
            dgvUsers.AllowUserToDeleteRows = false;
            dgvUsers.RowHeadersVisible = false;
            dgvUsers.AutoSizeColumnsMode = DataGridViewAutoSizeColumnsMode.Fill;
            dgvUsers.Font = new Font("Segoe UI", 9.5F);

            dgvUsers.Columns.Add("colPin", "PIN (NIPD/NIY)");
            dgvUsers.Columns.Add("colName", "Nama Siswa / PTK");
            dgvUsers.Columns.Add("colPriv", "Hak Akses (Privilege)");
            dgvUsers.Columns.Add("colPwd", "Password");
            dgvUsers.Columns.Add("colRfid", "Nomor RFID / Kartu");
            dgvUsers.Columns.Add("colTmpl", "Sidik Jari");

            dgvUsers.Columns[0].FillWeight = 20;
            dgvUsers.Columns[1].FillWeight = 35;
            dgvUsers.Columns[2].FillWeight = 20;
            dgvUsers.Columns[3].FillWeight = 15;
            dgvUsers.Columns[4].FillWeight = 20;
            dgvUsers.Columns[5].FillWeight = 15;

            dgvUsers.CellDoubleClick += (s, e) =>
            {
                if (e.RowIndex >= 0) EditSelectedUser();
            };

            tabUsers.Controls.Add(dgvUsers);
            dgvUsers.BringToFront();

            // Status Bar User Count
            lblUserCountInfo = new Label();
            lblUserCountInfo.Dock = DockStyle.Bottom;
            lblUserCountInfo.Height = 28;
            lblUserCountInfo.BackColor = Color.FromArgb(241, 245, 249);
            lblUserCountInfo.ForeColor = Color.FromArgb(71, 85, 105);
            lblUserCountInfo.TextAlign = ContentAlignment.MiddleLeft;
            lblUserCountInfo.Padding = new Padding(15, 0, 0, 0);
            lblUserCountInfo.Text = "Data belum dimuat. Klik tombol 'Muat Ulang Pengguna' di atas.";
            tabUsers.Controls.Add(lblUserCountInfo);
        }

        // =====================================================================
        // TAB 3: PENGATURAN KONEKSI & API
        // =====================================================================
        private void BuildSettingsTab()
        {
            tabSettings.BackColor = Color.FromArgb(248, 250, 252);
            tabSettings.AutoScroll = true;

            int curY = 20;

            // SECTION 1: FSERVICE
            GroupBox grpFService = new GroupBox();
            grpFService.Text = " Konfigurasi FService & Mesin EasyLink ";
            grpFService.Location = new Point(20, curY);
            grpFService.Size = new Size(800, 155);
            grpFService.Font = new Font("Segoe UI", 10F, FontStyle.Bold);

            Label lblIp = new Label();
            lblIp.Text = "FService Host / IP:";
            lblIp.Font = new Font("Segoe UI", 9.5F);
            lblIp.Location = new Point(20, 35);
            lblIp.Size = new Size(130, 22);
            grpFService.Controls.Add(lblIp);

            txtFServiceIp = new TextBox();
            txtFServiceIp.Font = new Font("Segoe UI", 9.5F);
            txtFServiceIp.Text = config.fservice_ip;
            txtFServiceIp.Location = new Point(160, 32);
            txtFServiceIp.Size = new Size(160, 25);
            grpFService.Controls.Add(txtFServiceIp);

            Label lblPort = new Label();
            lblPort.Text = "Port:";
            lblPort.Font = new Font("Segoe UI", 9.5F);
            lblPort.Location = new Point(340, 35);
            lblPort.Size = new Size(45, 22);
            grpFService.Controls.Add(lblPort);

            numFServicePort = new NumericUpDown();
            numFServicePort.Font = new Font("Segoe UI", 9.5F);
            numFServicePort.Minimum = 1;
            numFServicePort.Maximum = 65535;
            numFServicePort.Value = config.fservice_port;
            numFServicePort.Location = new Point(390, 32);
            numFServicePort.Size = new Size(90, 25);
            grpFService.Controls.Add(numFServicePort);

            Label lblSn = new Label();
            lblSn.Text = "Serial Number:";
            lblSn.Font = new Font("Segoe UI", 9.5F);
            lblSn.Location = new Point(20, 75);
            lblSn.Size = new Size(130, 22);
            grpFService.Controls.Add(lblSn);

            txtDeviceSn = new TextBox();
            txtDeviceSn.Font = new Font("Segoe UI", 9.5F);
            txtDeviceSn.Text = config.device_sn;
            txtDeviceSn.Location = new Point(160, 72);
            txtDeviceSn.Size = new Size(200, 25);
            grpFService.Controls.Add(txtDeviceSn);

            btnTestFService = new Button();
            btnTestFService.Text = "⚡  Uji Koneksi FService";
            btnTestFService.Font = new Font("Segoe UI", 9F, FontStyle.Regular);
            btnTestFService.BackColor = Color.FromArgb(241, 245, 249);
            btnTestFService.Location = new Point(160, 110);
            btnTestFService.Size = new Size(170, 30);
            btnTestFService.Click += async (s, e) => await TestFServiceConnection();
            grpFService.Controls.Add(btnTestFService);

            tabSettings.Controls.Add(grpFService);

            curY += 175;

            // SECTION 2: API MKDC
            GroupBox grpMkdc = new GroupBox();
            grpMkdc.Text = " Konfigurasi API MKDC ";
            grpMkdc.Location = new Point(20, curY);
            grpMkdc.Size = new Size(800, 215);
            grpMkdc.Font = new Font("Segoe UI", 10F, FontStyle.Bold);

            Label lblEnv = new Label();
            lblEnv.Text = "Environment Target:";
            lblEnv.Font = new Font("Segoe UI", 9.5F);
            lblEnv.Location = new Point(20, 35);
            lblEnv.Size = new Size(130, 22);
            grpMkdc.Controls.Add(lblEnv);

            rbEnvProd = new RadioButton();
            rbEnvProd.Text = "Production (Online)";
            rbEnvProd.Font = new Font("Segoe UI", 9.5F);
            rbEnvProd.Location = new Point(160, 32);
            rbEnvProd.AutoSize = true;
            rbEnvProd.Checked = (config.api_env == "prod");
            grpMkdc.Controls.Add(rbEnvProd);

            rbEnvDev = new RadioButton();
            rbEnvDev.Text = "Development (Localhost)";
            rbEnvDev.Font = new Font("Segoe UI", 9.5F);
            rbEnvDev.Location = new Point(320, 32);
            rbEnvDev.AutoSize = true;
            rbEnvDev.Checked = (config.api_env == "dev");
            grpMkdc.Controls.Add(rbEnvDev);

            Label lblProd = new Label();
            lblProd.Text = "URL API Prod:";
            lblProd.Font = new Font("Segoe UI", 9.5F);
            lblProd.Location = new Point(20, 72);
            lblProd.Size = new Size(130, 22);
            grpMkdc.Controls.Add(lblProd);

            txtApiProdUrl = new TextBox();
            txtApiProdUrl.Font = new Font("Segoe UI", 9.5F);
            txtApiProdUrl.Text = config.api_prod_url;
            txtApiProdUrl.Location = new Point(160, 69);
            txtApiProdUrl.Size = new Size(450, 25);
            grpMkdc.Controls.Add(txtApiProdUrl);

            Label lblDev = new Label();
            lblDev.Text = "URL API Dev:";
            lblDev.Font = new Font("Segoe UI", 9.5F);
            lblDev.Location = new Point(20, 107);
            lblDev.Size = new Size(130, 22);
            grpMkdc.Controls.Add(lblDev);

            txtApiDevUrl = new TextBox();
            txtApiDevUrl.Font = new Font("Segoe UI", 9.5F);
            txtApiDevUrl.Text = config.api_dev_url;
            txtApiDevUrl.Location = new Point(160, 104);
            txtApiDevUrl.Size = new Size(450, 25);
            grpMkdc.Controls.Add(txtApiDevUrl);

            Label lblTok = new Label();
            lblTok.Text = "API Secret Token:";
            lblTok.Font = new Font("Segoe UI", 9.5F);
            lblTok.Location = new Point(20, 142);
            lblTok.Size = new Size(130, 22);
            grpMkdc.Controls.Add(lblTok);

            txtApiToken = new TextBox();
            txtApiToken.Font = new Font("Segoe UI", 9.5F);
            txtApiToken.Text = config.api_token;
            txtApiToken.Location = new Point(160, 139);
            txtApiToken.Size = new Size(320, 25);
            grpMkdc.Controls.Add(txtApiToken);

            btnTestMkdcApi = new Button();
            btnTestMkdcApi.Text = "🌐  Uji Koneksi Server MKDC";
            btnTestMkdcApi.Font = new Font("Segoe UI", 9F, FontStyle.Regular);
            btnTestMkdcApi.BackColor = Color.FromArgb(241, 245, 249);
            btnTestMkdcApi.Location = new Point(160, 173);
            btnTestMkdcApi.Size = new Size(190, 30);
            btnTestMkdcApi.Click += async (s, e) => await TestMkdcConnection();
            grpMkdc.Controls.Add(btnTestMkdcApi);

            tabSettings.Controls.Add(grpMkdc);

            curY += 235;

            // SECTION 3: OPTIONS & SAVE
            chkMinimizeToTray = new CheckBox();
            chkMinimizeToTray.Text = "Minimize ke System Tray saat tombol close [X] ditekan";
            chkMinimizeToTray.Checked = config.minimize_to_tray;
            chkMinimizeToTray.Location = new Point(25, curY);
            chkMinimizeToTray.AutoSize = true;
            tabSettings.Controls.Add(chkMinimizeToTray);

            curY += 35;
            btnSaveSettings = new Button();
            btnSaveSettings.Text = "💾  Simpan Seluruh Pengaturan";
            btnSaveSettings.BackColor = Color.FromArgb(16, 185, 129); // Emerald-600
            btnSaveSettings.ForeColor = Color.White;
            btnSaveSettings.FlatStyle = FlatStyle.Flat;
            btnSaveSettings.FlatAppearance.BorderSize = 0;
            btnSaveSettings.Font = new Font("Segoe UI", 10F, FontStyle.Bold);
            btnSaveSettings.Size = new Size(240, 38);
            btnSaveSettings.Location = new Point(25, curY);
            btnSaveSettings.Click += (s, e) => ApplyAndSaveSettings();
            tabSettings.Controls.Add(btnSaveSettings);
        }

        // =====================================================================
        // LOGIKA SINKRONISASI LOG PRESENSI KE MKDC
        // =====================================================================
        private async Task ExecuteSyncProcess()
        {
            if (isSyncingInProgress) return;
            isSyncingInProgress = true;
            btnSyncNow.Enabled = false;
            btnSyncNow.Text = "⏳  Menarik & Mengirim Data...";

            AppendLog("------------------------------------------------------------------");
            AppendLog(string.Format("[{0}] Memulai proses sinkronisasi log presensi...", DateTime.Now.ToString("HH:mm:ss")));

            try
            {
                string ip = config.fservice_ip;
                int port = config.fservice_port;
                string sn = config.device_sn;
                string mode = config.sync_mode;
                string baseApiUrl = config.GetActiveApiBaseUrl();
                string token = config.api_token;

                // 1. Tarik log dari FService di thread background
                AppendLog(string.Format("Menghubungi FService {0}:{1} (Mode: {2})...", ip, port, mode));
                List<LogRecord> logs = await Task.Run(() => FServiceClient.FetchScanlog(ip, port, sn, mode, AppendLog));

                if (logs == null || logs.Count == 0)
                {
                    AppendLog("Tidak ada log presensi baru ditemukan pada mesin.");
                    lblLastSync.Text = "Terakhir Sync: " + DateTime.Now.ToString("HH:mm:ss") + " (0 log)";
                    ShowNotification("Sinkronisasi Log Selesai", "Tidak ada log baru pada mesin.");
                    return;
                }

                AppendLog(string.Format("Berhasil membaca {0} record log presensi dari mesin.", logs.Count));

                // 2. Kirim dalam batch ke API MKDC (maks 200 per batch)
                int batchSize = 200;
                int totalInserted = 0;
                int totalOverwrite = 0;
                int totalIgnored = 0;
                int batchIndex = 0;

                for (int i = 0; i < logs.Count; i += batchSize)
                {
                    batchIndex++;
                    int count = Math.Min(batchSize, logs.Count - i);
                    List<LogRecord> chunk = logs.GetRange(i, count);

                    AppendLog(string.Format("Mengirim Batch #{0} ({1} logs) ke API MKDC...", batchIndex, count));

                    Dictionary<string, object> res = await Task.Run(() => MkdcApiClient.SendLogsToMkdc(baseApiUrl, token, chunk));

                    if (res != null && res.ContainsKey("status") && res["status"].ToString().ToLower() == "success")
                    {
                        int inserted = res.ContainsKey("inserted") ? Convert.ToInt32(res["inserted"]) : 0;
                        int overwrite = res.ContainsKey("overwrite") ? Convert.ToInt32(res["overwrite"]) : 0;
                        int ignored = res.ContainsKey("ignored") ? Convert.ToInt32(res["ignored"]) : 0;

                        totalInserted += inserted;
                        totalOverwrite += overwrite;
                        totalIgnored += ignored;

                        AppendLog(string.Format("Batch #{0} Sukses: {1} data baru, {2} overwrite, {3} diabaikan.", batchIndex, inserted, overwrite, ignored));
                    }
                    else
                    {
                        string msg = (res != null && res.ContainsKey("message")) ? res["message"].ToString() : "Gagal";
                        AppendLog(string.Format("Peringatan Batch #{0}: Respon API -> {1}", batchIndex, msg));
                    }
                }

                totalLogsSyncedToday += totalInserted;
                lblTotalSyncedToday.Text = string.Format("Total Terkirim Sesi Ini: {0} Data", totalLogsSyncedToday);
                lblLastSync.Text = string.Format("Terakhir Sync: {0} ({1} terkirim)", DateTime.Now.ToString("HH:mm:ss"), logs.Count);

                AppendLog(string.Format("Selesai! Total log berhasil diproses: {0} record (Baru: {1}, Update: {2}).", logs.Count, totalInserted, totalOverwrite));
                ShowNotification("MKDC Bridge: Sinkronisasi Sukses", string.Format("{0} log berhasil disinkronkan ke server MKDC.", logs.Count));
            }
            catch (Exception ex)
            {
                AppendLog("Gagal eksekusi sinkronisasi: " + ex.Message);
                ShowNotification("MKDC Bridge: Sinkronisasi Gagal", ex.Message);
            }
            finally
            {
                isSyncingInProgress = false;
                btnSyncNow.Enabled = true;
                btnSyncNow.Text = "▶  Tarik Log & Kirim ke MKDC";
            }
        }

        // =====================================================================
        // LOGIKA MANAJEMEN PENGGUNA (LIHAT & EDIT - NO DELETE)
        // =====================================================================
        private async Task LoadUsersFromMachine()
        {
            btnReloadUsers.Enabled = false;
            btnReloadUsers.Text = "⏳  Memuat Data Pengguna...";
            lblUserCountInfo.Text = "Sedang menarik pengguna dari mesin via FService Paging...";

            try
            {
                string ip = config.fservice_ip;
                int port = config.fservice_port;
                string sn = config.device_sn;

                List<UserRecord> users = await Task.Run(() => FServiceClient.FetchUsers(ip, port, sn, AppendLog));
                loadedUsers = users ?? new List<UserRecord>();

                FilterUsersTable();
                lblUserCountInfo.Text = string.Format("Total {0} pengguna berhasil dimuat dari mesin EasyLink.", loadedUsers.Count);
                AppendLog(string.Format("Berhasil memuat {0} data pengguna dari mesin.", loadedUsers.Count));
            }
            catch (Exception ex)
            {
                lblUserCountInfo.Text = "Gagal memuat pengguna: " + ex.Message;
                AppendLog("Gagal memuat data pengguna: " + ex.Message);
                MessageBox.Show("Gagal memuat pengguna dari mesin:\n" + ex.Message, "Kesalahan", MessageBoxButtons.OK, MessageBoxIcon.Error);
            }
            finally
            {
                btnReloadUsers.Enabled = true;
                btnReloadUsers.Text = "🔄  Muat Ulang Pengguna dari Mesin";
            }
        }

        private void FilterUsersTable()
        {
            string search = txtSearchUser.Text.Trim().ToLower();
            dgvUsers.Rows.Clear();

            foreach (UserRecord u in loadedUsers)
            {
                if (string.IsNullOrEmpty(search) || u.Pin.ToLower().Contains(search) || u.Name.ToLower().Contains(search))
                {
                    string privText = (u.Privilege == 14) ? "Administrator" : "User Biasa";
                    string tmplText = (u.TemplateCount > 0) ? u.TemplateCount + " Jari" : "Belum Ada";

                    int idx = dgvUsers.Rows.Add(u.Pin, u.Name, privText, string.IsNullOrEmpty(u.Password) ? "-" : "••••", string.IsNullOrEmpty(u.Rfid) ? "-" : u.Rfid, tmplText);
                    dgvUsers.Rows[idx].Tag = u;

                    if (u.Privilege == 14)
                    {
                        dgvUsers.Rows[idx].DefaultCellStyle.ForeColor = Color.FromArgb(180, 83, 9);
                        dgvUsers.Rows[idx].DefaultCellStyle.Font = new Font("Segoe UI", 9.5F, FontStyle.Bold);
                    }
                }
            }
        }

        private void EditSelectedUser()
        {
            if (dgvUsers.SelectedRows.Count == 0)
            {
                MessageBox.Show("Pilih baris pengguna yang ingin diedit terlebih dahulu.", "Pemberitahuan", MessageBoxButtons.OK, MessageBoxIcon.Information);
                return;
            }

            DataGridViewRow row = dgvUsers.SelectedRows[0];
            UserRecord user = row.Tag as UserRecord;
            if (user == null) return;

            using (EditUserForm form = new EditUserForm(user))
            {
                if (form.ShowDialog(this) == DialogResult.OK)
                {
                    // Kirim pembaruan ke FService
                    OperationResult res = FServiceClient.SetUser(config.fservice_ip, config.fservice_port, config.device_sn, user.Pin, user.Name, user.Password, user.Rfid, user.Privilege);

                    if (res.Success)
                    {
                        AppendLog(string.Format("Sukses edit user PIN {0} ({1}) ke mesin.", user.Pin, user.Name));
                        MessageBox.Show(res.Message, "Berhasil", MessageBoxButtons.OK, MessageBoxIcon.Information);
                        FilterUsersTable();
                    }
                    else
                    {
                        AppendLog(string.Format("Gagal edit user PIN {0}: {1}", user.Pin, res.Message));
                        MessageBox.Show(res.Message, "Gagal", MessageBoxButtons.OK, MessageBoxIcon.Error);
                    }
                }
            }
        }

        // =====================================================================
        // LOGIKA PENGUJIAN & PENYIMPANAN PENGATURAN
        // =====================================================================
        private async Task TestFServiceConnection()
        {
            btnTestFService.Enabled = false;
            btnTestFService.Text = "Menguji...";

            try
            {
                string ip = txtFServiceIp.Text.Trim();
                int port = (int)numFServicePort.Value;
                string sn = txtDeviceSn.Text.Trim();

                Dictionary<string, object> info = await Task.Run(() => FServiceClient.GetDeviceInfo(ip, port, sn));
                if (info != null)
                {
                    lblBadgeStatusFService.Text = "● FService: Online";
                    lblBadgeStatusFService.ForeColor = Color.FromArgb(74, 222, 128); // Green
                    MessageBox.Show(string.Format("Berhasil terhubung ke FService!\nMesin terdeteksi di {0}:{1}.\nSerial Number: {2}", ip, port, sn), "Koneksi Berhasil", MessageBoxButtons.OK, MessageBoxIcon.Information);
                }
                else
                {
                    lblBadgeStatusFService.Text = "● FService: Offline";
                    lblBadgeStatusFService.ForeColor = Color.FromArgb(248, 113, 113); // Red
                    MessageBox.Show("FService terhubung, namun mesin tidak merespons parameter dev/info.", "Peringatan", MessageBoxButtons.OK, MessageBoxIcon.Warning);
                }
            }
            catch (Exception ex)
            {
                lblBadgeStatusFService.Text = "● FService: Offline";
                lblBadgeStatusFService.ForeColor = Color.FromArgb(248, 113, 113); // Red
                MessageBox.Show("Gagal terhubung ke FService:\n" + ex.Message, "Kesalahan", MessageBoxButtons.OK, MessageBoxIcon.Error);
            }
            finally
            {
                btnTestFService.Enabled = true;
                btnTestFService.Text = "⚡  Uji Koneksi FService";
            }
        }

        private async Task TestMkdcConnection()
        {
            btnTestMkdcApi.Enabled = false;
            btnTestMkdcApi.Text = "Menguji...";

            try
            {
                string baseUrl = rbEnvProd.Checked ? txtApiProdUrl.Text.Trim() : txtApiDevUrl.Text.Trim();
                string token = txtApiToken.Text.Trim();

                OperationResult res = await Task.Run(() => MkdcApiClient.TestConnection(baseUrl, token));
                if (res.Success)
                {
                    lblBadgeStatusMkdc.Text = "● MKDC API: Online";
                    lblBadgeStatusMkdc.ForeColor = Color.FromArgb(74, 222, 128);
                    MessageBox.Show(res.Message, "Koneksi API Berhasil", MessageBoxButtons.OK, MessageBoxIcon.Information);
                }
                else
                {
                    lblBadgeStatusMkdc.Text = "● MKDC API: Offline";
                    lblBadgeStatusMkdc.ForeColor = Color.FromArgb(248, 113, 113);
                    MessageBox.Show(res.Message, "Koneksi API Gagal", MessageBoxButtons.OK, MessageBoxIcon.Warning);
                }
            }
            catch (Exception ex)
            {
                lblBadgeStatusMkdc.Text = "● MKDC API: Offline";
                lblBadgeStatusMkdc.ForeColor = Color.FromArgb(248, 113, 113);
                MessageBox.Show("Kesalahan: " + ex.Message, "Kesalahan", MessageBoxButtons.OK, MessageBoxIcon.Error);
            }
            finally
            {
                btnTestMkdcApi.Enabled = true;
                btnTestMkdcApi.Text = "🌐  Uji Koneksi Server MKDC";
            }
        }

        private void CheckAllConnections()
        {
            try
            {
                Dictionary<string, object> info = FServiceClient.GetDeviceInfo(config.fservice_ip, config.fservice_port, config.device_sn);
                this.Invoke((MethodInvoker)delegate
                {
                    lblBadgeStatusFService.Text = (info != null) ? "● FService: Online" : "● FService: Standby";
                    lblBadgeStatusFService.ForeColor = (info != null) ? Color.FromArgb(74, 222, 128) : Color.FromArgb(253, 224, 71);
                });
            }
            catch
            {
                this.Invoke((MethodInvoker)delegate
                {
                    lblBadgeStatusFService.Text = "● FService: Offline";
                    lblBadgeStatusFService.ForeColor = Color.FromArgb(248, 113, 113);
                });
            }

            try
            {
                OperationResult res = MkdcApiClient.TestConnection(config.GetActiveApiBaseUrl(), config.api_token);
                this.Invoke((MethodInvoker)delegate
                {
                    lblBadgeStatusMkdc.Text = res.Success ? "● MKDC API: Online" : "● MKDC API: Offline";
                    lblBadgeStatusMkdc.ForeColor = res.Success ? Color.FromArgb(74, 222, 128) : Color.FromArgb(248, 113, 113);
                });
            }
            catch
            {
                this.Invoke((MethodInvoker)delegate
                {
                    lblBadgeStatusMkdc.Text = "● MKDC API: Offline";
                    lblBadgeStatusMkdc.ForeColor = Color.FromArgb(248, 113, 113);
                });
            }
        }

        private void ApplyAndSaveSettings()
        {
            config.fservice_ip = txtFServiceIp.Text.Trim();
            config.fservice_port = (int)numFServicePort.Value;
            config.device_sn = txtDeviceSn.Text.Trim();

            config.api_env = rbEnvProd.Checked ? "prod" : "dev";
            config.api_prod_url = txtApiProdUrl.Text.Trim();
            config.api_dev_url = txtApiDevUrl.Text.Trim();
            config.api_token = txtApiToken.Text.Trim();

            config.minimize_to_tray = chkMinimizeToTray.Checked;

            SaveConfiguration();
            AppendLog("Pengaturan aplikasi berhasil disimpan ke config.json.");
            MessageBox.Show("Pengaturan berhasil disimpan!", "Sukses", MessageBoxButtons.OK, MessageBoxIcon.Information);

            Task.Run(() => CheckAllConnections());
        }

        // =====================================================================
        // AUTO SYNC TIMER
        // =====================================================================
        private void StartAutoSyncTimer()
        {
            StopAutoSyncTimer();
            autoSyncTimer = new System.Windows.Forms.Timer();
            autoSyncTimer.Interval = Math.Max(1, config.auto_sync_interval_minutes) * 60 * 1000;
            autoSyncTimer.Tick += async (s, e) =>
            {
                AppendLog("[Auto-Sync Timer] Menjalankan jadwal sinkronisasi otomatis...");
                await ExecuteSyncProcess();
            };
            autoSyncTimer.Start();
            AppendLog(string.Format("Penjadwal Auto-Sync aktif: Berjalan setiap {0} menit.", config.auto_sync_interval_minutes));
        }

        private void StopAutoSyncTimer()
        {
            if (autoSyncTimer != null)
            {
                autoSyncTimer.Stop();
                autoSyncTimer.Dispose();
                autoSyncTimer = null;
            }
        }

        // =====================================================================
        // SYSTEM TRAY & HELPER
        // =====================================================================
        private void SetupTrayIcon()
        {
            trayMenu = new ContextMenuStrip();
            trayMenu.Items.Add("Buka Aplikasi", null, (s, e) => RestoreFromTray());
            trayMenu.Items.Add("Sinkronkan Log Sekarang", null, async (s, e) => await ExecuteSyncProcess());
            trayMenu.Items.Add("-");
            trayMenu.Items.Add("Keluar", null, (s, e) =>
            {
                trayIcon.Visible = false;
                Application.Exit();
            });

            trayIcon = new NotifyIcon();
            trayIcon.Text = "MKDC Fingerprint Bridge";
            trayIcon.Icon = this.Icon ?? SystemIcons.Application;
            trayIcon.ContextMenuStrip = trayMenu;
            trayIcon.Visible = true;
            trayIcon.DoubleClick += (s, e) => RestoreFromTray();

            this.FormClosing += (s, e) =>
            {
                if (config.minimize_to_tray && e.CloseReason == CloseReason.UserClosing)
                {
                    e.Cancel = true;
                    MinimizeToTray(false);
                }
                else
                {
                    trayIcon.Visible = false;
                }
            };
        }

        private void MinimizeToTray(bool showTip)
        {
            this.Hide();
            if (showTip)
            {
                trayIcon.ShowBalloonTip(2000, "MKDC Fingerprint Bridge", "Aplikasi berjalan di latar belakang (System Tray).", ToolTipIcon.Info);
            }
        }

        private void RestoreFromTray()
        {
            this.Show();
            this.WindowState = FormWindowState.Normal;
            this.BringToFront();
        }

        private void ShowNotification(string title, string text)
        {
            if (trayIcon != null && trayIcon.Visible)
            {
                trayIcon.ShowBalloonTip(3000, title, text, ToolTipIcon.Info);
            }
        }

        private void AppendLog(string message)
        {
            if (txtLogMonitor.InvokeRequired)
            {
                txtLogMonitor.Invoke(new Action<string>(AppendLog), message);
                return;
            }

            string line = string.Format("[{0}] {1}\r\n", DateTime.Now.ToString("HH:mm:ss"), message);
            txtLogMonitor.AppendText(line);
            txtLogMonitor.SelectionStart = txtLogMonitor.Text.Length;
            txtLogMonitor.ScrollToCaret();
        }
    }
}
