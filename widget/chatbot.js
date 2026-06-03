/* ── Sarvam Chatbot Widget v1.0 ────────────────────────────────────────────── */
(function () {
  'use strict';

  // ── Config (override via window.SarvamChatConfig before loading this script) ─
  const cfg = Object.assign({
    apiUrl:       '/api/chat.php',
    instituteName:'Sarvam Career Institute',
    greeting:     "Hi! 👋 I'm the Sarvam assistant. Ask me about our NEET batches, fees, admissions, or anything else!",
    quickReplies: [
      'Our batches',
      'Fee structure',
      'Next batch dates',
      'Register now',
      'Contact us',
    ],
    primaryColor: '#0d5960',
  }, window.SarvamChatConfig || {});

  // ── State ────────────────────────────────────────────────────────────────────
  let history   = [];
  let isOpen    = false;
  let isWaiting = false;

  // ── Inject CSS ───────────────────────────────────────────────────────────────
  if (!document.getElementById('sarvam-chat-css')) {
    const link  = document.createElement('link');
    link.id     = 'sarvam-chat-css';
    link.rel    = 'stylesheet';
    link.href   = (window.SarvamChatConfig && window.SarvamChatConfig.cssUrl)
                    || (document.currentScript
                          ? document.currentScript.src.replace('chatbot.js', 'chatbot.css')
                          : '/widget/chatbot.css');
    document.head.appendChild(link);
  }

  // ── Build HTML ───────────────────────────────────────────────────────────────
  const wrapper = document.createElement('div');
  wrapper.id    = 'sarvam-chat-wrapper';
  wrapper.innerHTML = `
    <!-- Floating button -->
    <button id="sarvam-chat-btn" aria-label="Open chat">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
      </svg>
      <span class="sarvam-notif" id="sarvam-notif"></span>
    </button>

    <!-- Chat window -->
    <div id="sarvam-chat-window" role="dialog" aria-label="Chat with ${cfg.instituteName}">

      <div id="sarvam-chat-header">
        <div class="sarvam-avatar">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <circle cx="12" cy="8" r="4"/><path d="M4 20c0-4 3.6-7 8-7s8 3 8 7"/>
          </svg>
        </div>
        <div class="sarvam-header-info">
          <h3>${cfg.instituteName} Assistant</h3>
          <p><span class="sarvam-status-dot"></span>Online — replies instantly</p>
        </div>
        <button id="sarvam-close-btn" aria-label="Close chat">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round">
            <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
          </svg>
        </button>
      </div>

      <div id="sarvam-messages"></div>

      <div id="sarvam-quick-replies"></div>

      <div id="sarvam-input-area">
        <input id="sarvam-input" type="text" placeholder="Type your question…" autocomplete="off" maxlength="500" />
        <button id="sarvam-send-btn" aria-label="Send">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/>
          </svg>
        </button>
      </div>

    </div>
  `;
  document.body.appendChild(wrapper);

  // ── Element refs ─────────────────────────────────────────────────────────────
  const chatBtn    = document.getElementById('sarvam-chat-btn');
  const chatWindow = document.getElementById('sarvam-chat-window');
  const closeBtn   = document.getElementById('sarvam-close-btn');
  const messages   = document.getElementById('sarvam-messages');
  const input      = document.getElementById('sarvam-input');
  const sendBtn    = document.getElementById('sarvam-send-btn');
  const qrContainer= document.getElementById('sarvam-quick-replies');
  const notifDot   = document.getElementById('sarvam-notif');

  // ── Helpers ──────────────────────────────────────────────────────────────────
  function nowTime() {
    return new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
  }

  function appendMessage(role, text) {
    const div    = document.createElement('div');
    div.className = `sarvam-msg sarvam-${role}`;
    div.innerHTML = `
      <div class="sarvam-bubble">${escapeHtml(text).replace(/\n/g, '<br>')}</div>
      <span class="sarvam-time">${nowTime()}</span>
    `;
    messages.appendChild(div);
    messages.scrollTop = messages.scrollHeight;
    return div;
  }

  function showTyping() {
    const div    = document.createElement('div');
    div.className = 'sarvam-msg sarvam-bot sarvam-typing';
    div.id        = 'sarvam-typing-indicator';
    div.innerHTML = '<div class="sarvam-bubble"><span></span><span></span><span></span></div>';
    messages.appendChild(div);
    messages.scrollTop = messages.scrollHeight;
  }

  function hideTyping() {
    const el = document.getElementById('sarvam-typing-indicator');
    if (el) el.remove();
  }

  function escapeHtml(str) {
    return str
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
  }

  function renderQuickReplies(chips) {
    qrContainer.innerHTML = '';
    chips.forEach(label => {
      const btn = document.createElement('button');
      btn.className   = 'sarvam-chip';
      btn.textContent = label;
      btn.onclick     = () => sendMessage(label);
      qrContainer.appendChild(btn);
    });
  }

  function setWaiting(val) {
    isWaiting        = val;
    sendBtn.disabled = val;
    input.disabled   = val;
  }

  // ── Core: send message ───────────────────────────────────────────────────────
  async function sendMessage(text) {
    text = (text || input.value).trim();
    if (!text || isWaiting) return;

    input.value = '';
    qrContainer.innerHTML = '';
    appendMessage('user', text);
    history.push({ role: 'user', content: text });

    setWaiting(true);
    showTyping();

    try {
      const res  = await fetch(cfg.apiUrl, {
        method:  'POST',
        headers: { 'Content-Type': 'application/json' },
        body:    JSON.stringify({ messages: history }),
      });
      const data = await res.json();
      hideTyping();

      if (data.error) throw new Error(data.error);

      const reply = data.reply;
      history.push({ role: 'assistant', content: reply });
      appendMessage('bot', reply);

    } catch (err) {
      hideTyping();
      appendMessage('bot', "Sorry, I'm having trouble connecting. Please try again or contact us directly.");
      console.error('[Sarvam Chat]', err);
    } finally {
      setWaiting(false);
      input.focus();
    }
  }

  // ── Toggle open/close ────────────────────────────────────────────────────────
  function openChat() {
    isOpen = true;
    chatWindow.classList.add('sarvam-open');
    chatBtn.setAttribute('aria-expanded', 'true');
    notifDot.style.display = 'none';
    input.focus();
  }

  function closeChat() {
    isOpen = false;
    chatWindow.classList.remove('sarvam-open');
    chatBtn.setAttribute('aria-expanded', 'false');
  }

  // ── Init ─────────────────────────────────────────────────────────────────────
  function init() {
    // Greeting message
    appendMessage('bot', cfg.greeting);
    history.push({ role: 'assistant', content: cfg.greeting });
    renderQuickReplies(cfg.quickReplies);

    // Events
    chatBtn.addEventListener('click',  () => isOpen ? closeChat() : openChat());
    closeBtn.addEventListener('click', closeChat);

    input.addEventListener('keydown', e => {
      if (e.key === 'Enter' && !e.shiftKey) {
        e.preventDefault();
        sendMessage();
      }
    });
    sendBtn.addEventListener('click', () => sendMessage());

    // Close on Escape
    document.addEventListener('keydown', e => {
      if (e.key === 'Escape' && isOpen) closeChat();
    });

    // Auto-open after 3 s on first visit
    if (!sessionStorage.getItem('sarvam-chat-seen')) {
      setTimeout(() => {
        openChat();
        sessionStorage.setItem('sarvam-chat-seen', '1');
      }, 3000);
    }
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
