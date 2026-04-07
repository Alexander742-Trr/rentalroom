(function () {
  var currentScript = document.currentScript;
  if (!currentScript) return;

  var endpoint = currentScript.getAttribute('data-endpoint') || 'chatbot.php';
  var toggle = document.createElement('button');
  toggle.className = 'chatbot-toggle';
  toggle.type = 'button';
  toggle.textContent = 'Chat Help';

  var panel = document.createElement('div');
  panel.className = 'chatbot-panel';
  panel.innerHTML = [
    '<div class="chatbot-head">Roomify Assistant</div>',
    '<div class="chatbot-body" id="chatbotBody">',
      '<div class="chatbot-msg bot">Hi. Ask me about booking, rent payment, calls, or owner contact.</div>',
    '</div>',
    '<form class="chatbot-form" id="chatbotForm">',
      '<input type="text" id="chatbotInput" placeholder="Type your question..." required>',
      '<button type="submit">Send</button>',
    '</form>'
  ].join('');

  document.body.appendChild(panel);
  document.body.appendChild(toggle);

  var body = panel.querySelector('#chatbotBody');
  var form = panel.querySelector('#chatbotForm');
  var input = panel.querySelector('#chatbotInput');

  function addMsg(text, who) {
    var d = document.createElement('div');
    d.className = 'chatbot-msg ' + who;
    d.textContent = text;
    body.appendChild(d);
    body.scrollTop = body.scrollHeight;
  }

  toggle.addEventListener('click', function () {
    panel.style.display = panel.style.display === 'block' ? 'none' : 'block';
  });

  form.addEventListener('submit', async function (e) {
    e.preventDefault();
    var msg = (input.value || '').trim();
    if (!msg) return;

    addMsg(msg, 'user');
    input.value = '';

    var fd = new FormData();
    fd.append('message', msg);

    try {
      var r = await fetch(endpoint, { method: 'POST', body: fd });
      var data = await r.json();
      addMsg((data && data.reply) ? data.reply : 'No reply available.', 'bot');
    } catch (err) {
      addMsg('Chat assistant is not available right now.', 'bot');
    }
  });
})();
