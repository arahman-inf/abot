<?php

header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

if ($_SERVER["REQUEST_METHOD"] === "OPTIONS") {
    http_response_code(204);
    exit;
}

require_once "funcs.php";

$_API_KEY = "qna-st407";

// Dibuka dari browser tanpa parameter -> tampilkan antarmuka chat ala WhatsApp.
// Kalau ada parameter key/input, jalan sebagai API JSON seperti biasa.
if ($_SERVER["REQUEST_METHOD"] === "GET" && !isset($_GET["key"]) && !isset($_GET["input"])) {
    header("Content-Type: text/html; charset=utf-8");
    ?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>abot</title>
<style>
  :root {
    --header: #008069; --header-text: #fff;
    --bg: #efeae2; --out: #d9fdd3; --in: #ffffff;
    --text: #111b21; --meta: #667781; --tick: #53bdeb;
    --bar: #f0f2f5; --input: #ffffff; --chip: #ffffffe6; --send: #00a884;
    --shadow: 0 1px .5px rgba(11,20,26,.13);
  }
  @media (prefers-color-scheme: dark) {
    :root {
      --header: #202c33; --bg: #0b141a; --out: #005c4b; --in: #202c33;
      --text: #e9edef; --meta: #8696a0; --bar: #202c33; --input: #2a3942;
      --chip: #182229e6; --shadow: none;
    }
  }
  * { box-sizing: border-box; margin: 0; }
  html, body { height: 100%; }
  body {
    font-family: "Segoe UI", Helvetica, Arial, sans-serif;
    color: var(--text); background: #d1d7db;
    display: flex; justify-content: center;
  }
  .app {
    width: 100%; max-width: 480px; height: 100%;
    display: flex; flex-direction: column; background: var(--bg);
    padding-top: env(safe-area-inset-top, 0px);
  }
  header {
    background: var(--header); color: var(--header-text);
    display: flex; align-items: center; gap: 12px; padding: 10px 14px;
  }
  .avatar {
    width: 40px; height: 40px; border-radius: 50%; background: #25d366; color: #fff;
    display: grid; place-items: center; font-weight: 600; font-size: 18px; flex: none;
  }
  .who { line-height: 1.25; min-width: 0; }
  .who b { font-weight: 500; font-size: 16px; display: block; }
  .who span { font-size: 13px; opacity: .8; }
  #chat {
    flex: 1; overflow-y: auto; padding: 12px 6% 12px;
    display: flex; flex-direction: column; gap: 3px;
    background-image:
      radial-gradient(circle at 20px 20px, rgba(128,128,128,.08) 2px, transparent 3px),
      radial-gradient(circle at 50px 50px, rgba(128,128,128,.06) 3px, transparent 4px);
    background-size: 64px 64px;
  }
  .day {
    align-self: center; background: var(--chip); color: var(--meta);
    font-size: 12.5px; padding: 5px 12px; border-radius: 8px;
    box-shadow: var(--shadow); margin: 6px 0 10px;
  }
  .msg {
    position: relative; max-width: 85%; padding: 6px 8px 6px 9px;
    border-radius: 8px; box-shadow: var(--shadow);
    font-size: 14.5px; line-height: 1.35; overflow-wrap: anywhere;
    margin-top: 6px;
  }
  .msg .t {
    float: right; margin: 6px 0 -3px 12px; font-size: 11px; color: var(--meta);
    display: inline-flex; gap: 3px; align-items: center;
  }
  .msg.out { align-self: flex-end; background: var(--out); border-top-right-radius: 0; }
  .msg.in  { align-self: flex-start; background: var(--in); border-top-left-radius: 0; }
  .msg.err { color: #c0392b; }
  .msg.out::after, .msg.in::after { content: ""; position: absolute; top: 0; width: 8px; height: 13px; }
  .msg.out::after { right: -8px; background: var(--out); clip-path: polygon(0 0, 100% 0, 0 100%); }
  .msg.in::after  { left: -8px;  background: var(--in);  clip-path: polygon(0 0, 100% 0, 100% 100%); }
  .tick { width: 16px; height: 11px; }
  .tick path { fill: none; stroke: var(--meta); stroke-width: 1.6; stroke-linecap: round; stroke-linejoin: round; }
  .tick.read path { stroke: var(--tick); }
  .typing { display: inline-flex; gap: 4px; padding: 5px 4px 3px; }
  .typing i { width: 7px; height: 7px; border-radius: 50%; background: var(--meta); opacity: .5; animation: blink 1.2s infinite; }
  .typing i:nth-child(2) { animation-delay: .2s; }
  .typing i:nth-child(3) { animation-delay: .4s; }
  @keyframes blink { 0%, 60%, 100% { opacity: .3; transform: none; } 30% { opacity: 1; transform: translateY(-3px); } }
  @media (prefers-reduced-motion: reduce) { .typing i { animation: none; } }
  form {
    display: flex; align-items: flex-end; gap: 8px;
    background: var(--bar); padding: 8px 10px calc(8px + env(safe-area-inset-bottom, 0px));
  }
  textarea {
    flex: 1; resize: none; border: 0; outline: 0; background: var(--input); color: var(--text);
    font: inherit; font-size: 15px; line-height: 1.3;
    padding: 10px 14px; border-radius: 22px; max-height: 110px;
  }
  textarea::placeholder { color: var(--meta); }
  button {
    width: 44px; height: 44px; border: 0; border-radius: 50%; flex: none;
    background: var(--send); color: #fff; cursor: pointer; display: grid; place-items: center;
  }
  button:disabled { opacity: .5; cursor: default; }
  button:focus-visible, textarea:focus-visible { outline: 2px solid var(--tick); outline-offset: 2px; }
  button svg { width: 22px; height: 22px; fill: currentColor; }
</style>
</head>
<body>
<div class="app">
  <header>
    <div class="avatar" aria-hidden="true">A</div>
    <div class="who">
      <b>abot</b>
      <span id="statusText">online</span>
    </div>
  </header>

  <main id="chat" aria-live="polite">
    <div class="day">Hari ini</div>
  </main>

  <form id="form" autocomplete="off">
    <textarea id="box" rows="1" placeholder="Ketik pesan" aria-label="Ketik pesan"></textarea>
    <button id="send" type="submit" aria-label="Kirim">
      <svg viewBox="0 0 24 24"><path d="M2 21l21-9L2 3v7l15 2-15 2z"/></svg>
    </button>
  </form>
</div>

<script>
(function () {
  // Diisi otomatis dari $_API_KEY di index.php.
  var API_URL = "index.php";
  var API_KEY = <?= json_encode($_API_KEY) ?>;

  var chat = document.getElementById("chat");
  var form = document.getElementById("form");
  var box = document.getElementById("box");
  var sendBtn = document.getElementById("send");
  var statusText = document.getElementById("statusText");

  function tickSvg(read) {
    return '<svg class="tick' + (read ? ' read' : '') + '" viewBox="0 0 16 11"><path d="M1 6l3 3 6-7M6 8l1 1 6-7"/></svg>';
  }

  function clock() {
    var d = new Date();
    return String(d.getHours()).padStart(2, "0") + ":" + String(d.getMinutes()).padStart(2, "0");
  }

  function addMsg(text, who, isError) {
    var el = document.createElement("div");
    el.className = "msg " + who + (isError ? " err" : "");
    var body = document.createElement("span");
    body.textContent = text;
    var t = document.createElement("span");
    t.className = "t";
    t.innerHTML = clock() + (who === "out" ? tickSvg(false) : "");
    el.appendChild(body);
    el.appendChild(t);
    chat.appendChild(el);
    chat.scrollTop = chat.scrollHeight;
    return el;
  }

  function markRead(el) {
    el.querySelector(".t").innerHTML = clock() + tickSvg(true);
  }

  function showTyping() {
    var el = document.createElement("div");
    el.className = "msg in";
    el.innerHTML = '<span class="typing"><i></i><i></i><i></i></span>';
    chat.appendChild(el);
    chat.scrollTop = chat.scrollHeight;
    statusText.textContent = "sedang mengetik...";
    return el;
  }

  function sleep(ms) { return new Promise(function (r) { setTimeout(r, ms); }); }

  async function ask(text) {
    var url = API_URL + "?key=" + encodeURIComponent(API_KEY) + "&input=" + encodeURIComponent(text);
    var res = await fetch(url);
    var raw = await res.text();

    // Ambil bagian JSON saja, kalau PHP mengeluarkan warning/notice sebelum JSON
    var start = raw.indexOf("{");
    var data = null;
    try { data = JSON.parse(start >= 0 ? raw.slice(start) : raw); } catch (e) {}

    if (!data) {
      var snippet = raw.replace(/<[^>]*>/g, " ").replace(/\s+/g, " ").trim().slice(0, 300);
      throw new Error("Server tidak mengirim JSON (HTTP " + res.status + ", " + res.url + "). Isi: " + snippet);
    }
    if (!res.ok) throw new Error(data.message || "Terjadi kesalahan (HTTP " + res.status + ")");
    if (data.response == null) throw new Error(data.message || "Respons kosong dari server.");
    return data.response;
  }

  async function submit() {
    var text = box.value.trim();
    if (!text) return;

    var mine = addMsg(text, "out");
    box.value = "";
    box.style.height = "auto";
    sendBtn.disabled = true;

    var typing = showTyping();
    try {
      var results = await Promise.all([ask(text), sleep(600)]);
      markRead(mine);
      typing.remove();
      addMsg(results[0], "in");
    } catch (e) {
      console.error(e);
      typing.remove();
      var msg = (e instanceof TypeError)
        ? "Tidak bisa terhubung ke " + API_URL + ". Buka halaman lewat server PHP (http://localhost/...), bukan klik dua kali file."
        : e.message;
      addMsg(msg, "in", true);
    } finally {
      statusText.textContent = "online";
      sendBtn.disabled = false;
      box.focus();
    }
  }

  form.addEventListener("submit", function (e) { e.preventDefault(); submit(); });

  box.addEventListener("keydown", function (e) {
    if (e.key === "Enter" && !e.shiftKey) { e.preventDefault(); submit(); }
  });

  box.addEventListener("input", function () {
    box.style.height = "auto";
    box.style.height = Math.min(box.scrollHeight, 110) + "px";
  });

  addMsg("Halo! Ada yang bisa aku bantu?", "in");
  box.focus();
})();
</script>
</body>
</html>
<?php
    exit;
}

$output = array(
    "timestamp" => date("Y-m-d H:i:s"),
    "message" => "Undefined",
    "input" => null,
    "response" => null
);

if ($_SERVER["REQUEST_METHOD"] !== "GET") {
    http_response_code(405);
    $output["message"] = "Method not allowed. Use GET.";
} elseif (!isset($_GET["key"]) || !isset($_GET["input"])) {
    http_response_code(400);
    $output["message"] = "Missing required parameters: 'key' and 'input'.";
} else {
    $key = $_GET["key"];
    $input = $_GET["input"];

    if ($key !== $_API_KEY) {
        http_response_code(401);
        $output["message"] = "API Key is not valid.";
    } else {
        $knowledge = load_data("data.json");
        if ($knowledge === false || !is_array($knowledge)) {
            http_response_code(500);
            $output["message"] = "Failed to load knowledge base.";
        } else {
            $output["message"] = "OK";
            $output["input"] = $input;
            $output["response"] = get_response($input, $knowledge);
        }
    }
}

header("Content-Type: application/json; charset=utf-8");
echo json_encode($output, JSON_UNESCAPED_UNICODE);