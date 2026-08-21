const { app, BrowserWindow, dialog } = require('electron');
const { spawn } = require('child_process');
const path = require('path');
const net = require('net');
const http = require('http');
const fs = require('fs');

let mainWindow;
let phpProcess;

// Ensure single instance lock
const gotTheLock = app.requestSingleInstanceLock();

if (!gotTheLock) {
  app.quit();
} else {
  app.on('second-instance', () => {
    if (mainWindow) {
      if (mainWindow.isMinimized()) mainWindow.restore();
      mainWindow.focus();
    }
  });
}

// Function to find an unused local TCP port
function findFreePort() {
  return new Promise((resolve, reject) => {
    const server = net.createServer();
    server.listen(0, '127.0.0.1', () => {
      const port = server.address().port;
      server.close(() => resolve(port));
    });
    server.on('error', reject);
  });
}

function isPortAvailable(port) {
  return new Promise((resolve) => {
    const server = net.createServer();
    server.once('error', () => resolve(false));
    server.once('listening', () => {
      server.close(() => resolve(true));
    });
    server.listen(port, '127.0.0.1');
  });
}

async function getPreferredPort(defaultPort = 8991) {
  const available = await isPortAvailable(defaultPort);
  if (available) {
    return defaultPort;
  }
  return findFreePort();
}

// Poll HTTP server until it responds with HTTP 200/302/404 or until timeout
function waitForServer(port, maxRetries = 40, interval = 150) {
  return new Promise((resolve, reject) => {
    let retries = 0;
    const check = () => {
      const req = http.get(`http://127.0.0.1:${port}/login.php`, (res) => {
        res.resume();
        resolve(true);
      });
      req.on('error', () => {
        retries++;
        if (retries >= maxRetries) {
          reject(new Error(`PHP server did not respond on port ${port} within timeout.`));
        } else {
          setTimeout(check, interval);
        }
      });
      req.end();
    };
    check();
  });
}

async function startPhpServer(port) {
  const baseDir = __dirname;
  let phpExecutable = path.join(baseDir, 'php-bin', 'php.exe');
  const phpIniPath = path.join(baseDir, 'php-bin', 'php.ini');
  const extDirPath = path.join(baseDir, 'php-bin', 'ext');

  let args = ['-S', `127.0.0.1:${port}`, '-t', baseDir];

  if (fs.existsSync(phpExecutable)) {
    if (fs.existsSync(phpIniPath)) {
      args.unshift('-c', phpIniPath);
    }
    if (fs.existsSync(extDirPath)) {
      args.unshift('-d', `extension_dir=${extDirPath}`);
    }
  } else {
    // Fallback to system php if php-bin isn't available
    phpExecutable = 'php';
  }

  const docRoot = baseDir;
  console.log(`Starting PHP server on port ${port} using ${phpExecutable}...`);

  phpProcess = spawn(phpExecutable, args, {
    cwd: docRoot,
    windowsHide: true
  });

  phpProcess.stdout.on('data', (data) => {
    console.log(`PHP: ${data}`);
  });

  phpProcess.stderr.on('data', (data) => {
    console.error(`PHP Error: ${data}`);
  });

  phpProcess.on('close', (code) => {
    console.log(`PHP process exited with code ${code}`);
  });

  // Wait for HTTP server to become responsive
  await waitForServer(port);
}

function createWindow(port) {
  const iconPath = path.join(__dirname, 'assets', 'img', 'pfa-logo.png');

  mainWindow = new BrowserWindow({
    width: 1280,
    height: 850,
    minWidth: 900,
    minHeight: 600,
    title: 'PFA Vehicle Maintenance Tracker',
    icon: fs.existsSync(iconPath) ? iconPath : undefined,
    autoHideMenuBar: true,
    show: false,
    webPreferences: {
      nodeIntegration: false,
      contextIsolation: true
    }
  });

  mainWindow.setMenu(null);
  const targetUrl = `http://127.0.0.1:${port}/login.php`;

  mainWindow.loadURL(targetUrl);

  mainWindow.once('ready-to-show', () => {
    mainWindow.show();
  });

  // Handle failure to load gracefully with auto-retry
  mainWindow.webContents.on('did-fail-load', (event, errorCode, errorDescription, validatedURL) => {
    console.error(`Failed to load ${validatedURL}: ${errorDescription} (${errorCode})`);
    setTimeout(() => {
      if (mainWindow && !mainWindow.isDestroyed()) {
        mainWindow.loadURL(targetUrl);
      }
    }, 1000);
  });

  mainWindow.on('closed', () => {
    mainWindow = null;
  });
}

app.whenReady().then(async () => {
  try {
    const port = await getPreferredPort(8991);
    await startPhpServer(port);
    createWindow(port);
  } catch (err) {
    console.error('Failed to launch application:', err);
    dialog.showErrorBox(
      'Application Error',
      'Failed to start backend database server:\n' + err.message + '\n\nPlease try restarting the application.'
    );
    app.quit();
  }
});

app.on('window-all-closed', () => {
  if (phpProcess) {
    try { phpProcess.kill(); } catch (e) {}
  }
  if (process.platform !== 'darwin') {
    app.quit();
  }
});

app.on('will-quit', () => {
  if (phpProcess) {
    try { phpProcess.kill(); } catch (e) {}
  }
});

