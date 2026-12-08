import express from 'express';
import makeWASocket, {
  DisconnectReason,
  downloadMediaMessage,
  fetchLatestBaileysVersion,
  useMultiFileAuthState
} from '@whiskeysockets/baileys';
import pino from 'pino';
import QRCode from 'qrcode';
import fs from 'fs';
import path from 'path';
import { fileURLToPath } from 'url';
import dotenv from 'dotenv';

dotenv.config();

const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);

const PORT = parseInt(process.env.PORT || '3200', 10);
const LARAVEL_WEBHOOK_URL = process.env.LARAVEL_WEBHOOK_URL || 'http://127.0.0.1:8000/api/whatsapp/webhook';
const LARAVEL_WEBHOOK_SECRET = process.env.LARAVEL_WEBHOOK_SECRET || '';
const SESSION_DIR = path.resolve(__dirname, '..', process.env.SESSION_DIR || 'wa-session');

const logger = pino({ level: 'warn' });

let sock = null;
let currentQrDataUrl = null;
let isConnected = false;
let connectedPhone = null;
let connectedName = null;
let isConnecting = false;
const sentByBotIds = new Set();

function trackBotMessage(sentMsg) {
  const id = sentMsg?.key?.id;
  if (!id) return;
  sentByBotIds.add(id);
  setTimeout(() => sentByBotIds.delete(id), 120000);
}

if (!fs.existsSync(SESSION_DIR)) {
  fs.mkdirSync(SESSION_DIR, { recursive: true });
}

function unwrapMessage(message) {
  if (!message) return null;
  if (message.documentWithCaptionMessage?.message) {
    return message.documentWithCaptionMessage.message;
  }
  if (message.ephemeralMessage?.message) {
    return unwrapMessage(message.ephemeralMessage.message);
  }
  if (message.viewOnceMessage?.message) {
    return unwrapMessage(message.viewOnceMessage.message);
  }
  return message;
}

async function startWhatsApp() {
  if (isConnecting) return;
  isConnecting = true;

  try {
    const { state, saveCreds } = await useMultiFileAuthState(SESSION_DIR);
    const { version } = await fetchLatestBaileysVersion();

    sock = makeWASocket({
      version,
      auth: state,
      logger,
      browser: ['SatSetPrint', 'Chrome', '1.0.0'],
      defaultQueryTimeoutMs: 60000,
      syncFullHistory: false
    });

    sock.ev.on('creds.update', saveCreds);

    sock.ev.on('connection.update', async ({ connection, lastDisconnect, qr }) => {
      if (qr) {
        try {
          currentQrDataUrl = await QRCode.toDataURL(qr, { errorCorrectionLevel: 'M', margin: 2, scale: 6 });
        } catch (err) {
          console.error('[SatSet-WA] QR generation error:', err);
        }
      }

      if (connection === 'close') {
        isConnected = false;
        connectedPhone = null;
        connectedName = null;

        const statusCode = lastDisconnect?.error?.output?.statusCode;
        const shouldReconnect = statusCode !== DisconnectReason.loggedOut;

        if (statusCode === DisconnectReason.loggedOut) {
          try {
            fs.rmSync(SESSION_DIR, { recursive: true, force: true });
          } catch {}
          currentQrDataUrl = null;
          isConnecting = false;
          setTimeout(() => startWhatsApp(), 3000);
        } else if (shouldReconnect) {
          isConnecting = false;
          setTimeout(() => startWhatsApp(), 4000);
        } else {
          isConnecting = false;
        }
      } else if (connection === 'open') {
        isConnected = true;
        currentQrDataUrl = null;
        isConnecting = false;

        const rawJid = sock.user?.id || '';
        connectedPhone = rawJid.split(':')[0] || rawJid.split('@')[0];
        connectedName = sock.user?.name || 'Sat Set Print';
        console.log(`[SatSet-WA] Connected as +${connectedPhone} (${connectedName})`);
      }
    });

    sock.ev.on('messages.upsert', async ({ messages, type }) => {
      if (type !== 'notify') return;

      for (const msg of messages) {
        try {
          const inner = unwrapMessage(msg.message);
          if (!inner) continue;

          const remoteJid = msg.key.remoteJid;
          if (!remoteJid || remoteJid.endsWith('@g.us') || remoteJid === 'status@broadcast') {
            continue;
          }
          const resolvedJid = (remoteJid.endsWith('@lid') && (msg.key.remoteJidAlt || msg.key.senderPn))
            ? (msg.key.remoteJidAlt || msg.key.senderPn)
            : remoteJid;

          const isFromMe = Boolean(msg.key.fromMe);
          if (isFromMe) {
            const msgId = msg.key.id;
            if (msgId && sentByBotIds.has(msgId)) {
              sentByBotIds.delete(msgId);
              continue;
            }
          }

          const docMsg = inner.documentMessage || null;
          const imgMsg = inner.imageMessage || null;

          const text =
            inner.conversation ||
            inner.extendedTextMessage?.text ||
            docMsg?.caption ||
            imgMsg?.caption ||
            '';

          const hasMedia = Boolean(docMsg || imgMsg);
          if (!isFromMe && !hasMedia && (!text || text.trim() === '')) {
            continue;
          }

          const senderPhone = resolvedJid.replace('@s.whatsapp.net', '').replace('@lid', '').split(':')[0];
          const pushName = msg.pushName || 'Pelanggan';

          if (isFromMe) {
            if (!text || text.trim() === '' || resolvedJid.endsWith('@lid')) {
              continue;
            }
            await fetch(LARAVEL_WEBHOOK_URL, {
              method: 'POST',
              headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
              body: JSON.stringify({
                from: senderPhone,
                name: pushName,
                message: text.trim(),
                from_admin: true,
                secret: LARAVEL_WEBHOOK_SECRET
              })
            }).catch((err) => console.error('[SatSet-WA] Admin sync error:', err));
            continue;
          }

          let webhookRes;

          if (hasMedia) {
            const mediaBuffer = await downloadMediaMessage(
              msg,
              'buffer',
              {},
              { logger, reuploadRequest: sock.updateMediaMessage }
            );

            const mediaType = docMsg ? 'document' : 'image';
            const mime = docMsg?.mimetype || imgMsg?.mimetype || 'application/octet-stream';
            const fallbackExt = mime.includes('pdf') ? 'pdf' : (mime.includes('png') ? 'png' : 'jpg');
            const fileName = docMsg?.fileName || `lampiran-${Date.now()}.${fallbackExt}`;

            const formData = new FormData();
            formData.append('from', senderPhone);
            formData.append('name', pushName);
            formData.append('message', text.trim());
            formData.append('media_type', mediaType);
            formData.append('secret', LARAVEL_WEBHOOK_SECRET);
            formData.append('media', new Blob([mediaBuffer], { type: mime }), fileName);

            webhookRes = await fetch(LARAVEL_WEBHOOK_URL, {
              method: 'POST',
              headers: { Accept: 'application/json' },
              body: formData
            });
          } else {
            webhookRes = await fetch(LARAVEL_WEBHOOK_URL, {
              method: 'POST',
              headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
              body: JSON.stringify({
                from: senderPhone,
                name: pushName,
                message: text.trim(),
                secret: LARAVEL_WEBHOOK_SECRET
              })
            });
          }

          if (!webhookRes.ok) {
            console.error(`[SatSet-WA] Webhook HTTP ${webhookRes.status}`);
            continue;
          }

          const responseData = await webhookRes.json();
          const replyText = responseData?.reply;
          const replyImageUrl = responseData?.reply_image_url;

          if (replyText && typeof replyText === 'string' && replyText.trim() !== '') {
            await sock.sendPresenceUpdate('composing', remoteJid);
            await new Promise((r) => setTimeout(r, 900));

            const sentMsg = await sock.sendMessage(remoteJid, { text: replyText });
            trackBotMessage(sentMsg);
            await sock.sendPresenceUpdate('available', remoteJid);
          }

          if (replyImageUrl && typeof replyImageUrl === 'string') {
            try {
              let imgRes = null;
              try {
                const localUrl = new URL(replyImageUrl);
                const webhookOrigin = new URL(LARAVEL_WEBHOOK_URL).origin;
                imgRes = await fetch(`${webhookOrigin}${localUrl.pathname}`);
              } catch {}
              if (!imgRes || !imgRes.ok) {
                imgRes = await fetch(replyImageUrl);
              }
              if (imgRes && imgRes.ok) {
                const imgBuf = Buffer.from(await imgRes.arrayBuffer());
                const sentImg = await sock.sendMessage(remoteJid, {
                  image: imgBuf,
                  caption: responseData?.reply_image_caption || 'QRIS Pembayaran'
                });
                trackBotMessage(sentImg);
              }
            } catch (imgErr) {
              console.error('[SatSet-WA] Failed to send reply image:', imgErr?.message || imgErr);
            }
          }
        } catch (err) {
          console.error('[SatSet-WA] Error processing message:', err);
        }
      }
    });
  } catch (err) {
    isConnecting = false;
    console.error('[SatSet-WA] Init error:', err);
    setTimeout(() => startWhatsApp(), 5000);
  }
}

const app = express();
app.use(express.json());

app.get('/status', (req, res) => {
  res.json({
    connected: isConnected,
    phone: connectedPhone,
    name: connectedName,
    qrAvailable: !!currentQrDataUrl
  });
});

app.get('/qr', (req, res) => {
  res.json({
    ok: true,
    connected: isConnected,
    qr: currentQrDataUrl
  });
});

app.post('/send', async (req, res) => {
  const { to, message } = req.body;
  if (!to || !message) {
    return res.status(400).json({ ok: false, message: 'Missing "to" or "message"' });
  }
  if (!isConnected || !sock) {
    return res.status(503).json({ ok: false, message: 'WhatsApp bot is not connected' });
  }

  try {
    let cleanPhone = String(to).replace(/[^0-9]/g, '');
    if (cleanPhone.startsWith('08')) cleanPhone = '628' + cleanPhone.slice(2);
    else if (cleanPhone.startsWith('8')) cleanPhone = '628' + cleanPhone.slice(1);

    let targetJid = `${cleanPhone}@s.whatsapp.net`;
    try {
      const results = await sock.onWhatsApp(cleanPhone);
      const check = Array.isArray(results) ? results[0] : null;
      if (Array.isArray(results) && (!check || !check.exists)) {
        return res.status(400).json({ ok: false, message: `Nomor +${cleanPhone} tidak terdaftar di WhatsApp.` });
      }
      if (check?.jid) {
        targetJid = check.jid;
      }
    } catch (lookupErr) {
      console.warn('[SatSet-WA] onWhatsApp check warning:', lookupErr?.message || lookupErr);
    }

    const sentMsg = await sock.sendMessage(targetJid, { text: message });
    trackBotMessage(sentMsg);
    console.log(`[SatSet-WA] Sent to ${targetJid} (id: ${sentMsg?.key?.id || '-'})`);
    return res.json({ ok: true });
  } catch (err) {
    console.error('[SatSet-WA] /send error:', err);
    return res.status(500).json({ ok: false, message: err?.message || 'Gagal mengirim pesan WhatsApp.' });
  }
});

app.post('/logout', async (req, res) => {
  try {
    if (sock) await sock.logout();
  } catch {}
  try {
    fs.rmSync(SESSION_DIR, { recursive: true, force: true });
  } catch {}
  isConnected = false;
  connectedPhone = null;
  connectedName = null;
  currentQrDataUrl = null;
  isConnecting = false;
  setTimeout(() => startWhatsApp(), 1500);
  return res.json({ ok: true });
});

app.post('/restart', async (req, res) => {
  if (sock) {
    try {
      sock.end(new Error('Manual restart'));
    } catch {}
  }
  isConnecting = false;
  setTimeout(() => startWhatsApp(), 1000);
  return res.json({ ok: true });
});

app.listen(PORT, '0.0.0.0', () => {
  console.log(`[SatSet-WA] Running on http://127.0.0.1:${PORT}`);
  startWhatsApp();
});
