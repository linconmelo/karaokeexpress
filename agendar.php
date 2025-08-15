<?php
require_once __DIR__ . '/funcoes.php';
require_login();

$user = $_SESSION['user'];
$planos = ['bronze'=>'Bronze','prata'=>'Prata','ouro'=>'Ouro'];
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Agendar Locação</title>
<link rel="stylesheet" href="style.css">
<script>
async function fetchDispon(dias=60){
    const plano = document.querySelector('input[name="plano"]:checked')?.value;
    if(!plano){ return; }
    const r = await fetch('api.php?action=disponibilidade&plano='+encodeURIComponent(plano)+'&dias='+dias);
    const data = await r.json();
    const tbody = document.getElementById('disp-body');
    tbody.innerHTML = '';
    for (const d of Object.keys(data)){
        const tr = document.createElement('tr');
        const td1 = document.createElement('td'); td1.textContent = d;
        const td2 = document.createElement('td'); td2.textContent = data[d];
        tr.appendChild(td1); tr.appendChild(td2);
        tbody.appendChild(tr);
    }
}

function step1Chosen(){
    document.getElementById('step2').classList.remove('hidden');
    fetchDispon(7);
}

async function onDateChange(inp){
    const d = inp.value;
    const plano = document.querySelector('input[name="plano"]:checked')?.value;
    const msg = document.getElementById('date-msg');
    if(!d || !plano){ msg.textContent=''; return; }
    const r = await fetch('api.php?action=checar&plano='+encodeURIComponent(plano)+'&data='+encodeURIComponent(d));
    const {disponivel} = await r.json();
    if(disponivel<=0){
        msg.textContent = 'Data indisponível para o plano escolhido.';
        document.getElementById('step3').classList.add('hidden');
    } else {
        msg.textContent = 'Disponível: '+disponivel;
        document.getElementById('qtd').max = disponivel;
        document.getElementById('qtd-hint').textContent = '(máx. '+disponivel+')';
        document.getElementById('step3').classList.remove('hidden');
    }
}

async function concluirPedido(ev){
    ev.preventDefault();
    const plano = document.querySelector('input[name="plano"]:checked')?.value;
    const data = document.getElementById('data').value;
    const qtd = document.getElementById('qtd').value;
    const combos = document.getElementById('combos').value;
    const r = await fetch('api.php?action=locar', {
        method:'POST',
        headers: {'Content-Type':'application/json'},
        body: JSON.stringify({plano, data, qtd, combos})
    });
    const res = await r.json();
    const out = document.getElementById('resultado');
    out.textContent = res.msg || '';
    if(res.ok){
        fetchDispon(7);
        document.getElementById('step3').classList.add('hidden');
        document.getElementById('data').value='';
        document.getElementById('date-msg').textContent='';
        alert('Pedido concluído!');
    } else {
        alert('Não foi possível concluir: '+(res.msg||'Erro'));
    }
}
</script>
</head>
<body>
<header class="topbar">
    <div>Olá, <?= htmlspecialchars($user['nome']) ?></div>
    <nav><a href="logout.php">Sair</a></nav>
</header>

<main class="container">
    <h1>Agendar Locação</h1>
    <div class="steps">
        <!-- Step 1: escolher plano -->
        <section class="card">
            <h2>1) Escolha um plano</h2>
            <div class="plans">
                <?php foreach ($planos as $k=>$v): ?>
                    <label class="plan">
                        <input type="radio" name="plano" value="<?= $k ?>" onchange="step1Chosen()">
                        <span class="badge <?= $k ?>"><?= $v ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
            <p class="muted">Após escolher, o calendário e as opções aparecerão.</p>
        </section>

        <!-- Step 2: calendário (data) -->
        <section id="step2" class="card hidden">
            <h2>2) Escolha a data</h2>
            <div class="grid2">
                <div>
                    <label>Data do evento
                        <input type="date" id="data" onchange="onDateChange(this)" min="<?= (new DateTime('today'))->format('Y-m-d') ?>">
                    </label>
                    <div id="date-msg" class="info"></div>
                </div>
                <div>
                    <h3>Disponibilidade (próximos 7 dias)</h3>
                    <div class="table-wrap">
                    <table class="table small">
                        <thead><tr><th>Data</th><th>Disponível</th></tr></thead>
                        <tbody id="disp-body"></tbody>
                    </table>
                    </div>
                </div>
            </div>
        </section>

        <!-- Step 3: combos + concluir -->
        <section id="step3" class="card hidden">
            <h2>3) Combos e conclusão</h2>
            <form onsubmit="concluirPedido(event)" class="stack">
                <label>Quantidade <span id="qtd-hint" class="muted"></span>
                    <input type="number" id="qtd" min="1" value="1">
                </label>
                <label>Combos/Opcional (texto livre)
                    <textarea id="combos" rows="3" placeholder="Ex.: Iluminação extra, máquina de fumaça..."></textarea>
                </label>
                <button class="btn primary" type="submit">Concluir Pedido</button>
            </form>
            <div id="resultado" class="info"></div>
        </section>
    </div>
</main>
</body>
</html>
