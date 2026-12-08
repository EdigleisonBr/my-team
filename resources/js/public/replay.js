// Replay da artilharia: soma os gols jogo a jogo e anima o top 8 (posição, barra e total)

const ROW_HEIGHT = 44;
const TOP = 8;
const STEP_MS = 900;

export function setupReplay() {
  const dialog = document.querySelector('[data-replay]');
  const dataTag = document.getElementById('replay-data');
  if (!dialog || !dataTag) return;

  const { players, matches } = JSON.parse(dataTag.textContent);
  const ids = Object.keys(players);
  const total = matches.length;

  const list = dialog.querySelector('[data-replay-list]');
  const range = dialog.querySelector('[data-replay-range]');
  const count = dialog.querySelector('[data-replay-count]');
  const playButton = dialog.querySelector('[data-replay-play]');
  const matchN = dialog.querySelector('[data-replay-n]');
  const matchScore = dialog.querySelector('[data-replay-score]');
  const matchScorers = dialog.querySelector('[data-replay-scorers]');

  // Uma linha por atleta, criada pelo DOM (o apelido entra como texto, nunca como HTML)
  const rows = {};
  ids.forEach((id) => {
    const row = document.createElement('div');
    row.className = 'replay-row';
    row.style.top = `${TOP * ROW_HEIGHT}px`;
    row.style.opacity = 0;
    row.innerHTML = '<span class="ps"></span><span class="nm"></span><div class="br"><div class="fl"></div></div><span class="gl">0</span><span class="dl"></span>';
    row.querySelector('.nm').textContent = players[id];
    list.append(row);
    rows[id] = row;
  });

  let current = 0;
  let timer = null;

  const totalsUntil = (n) => {
    const totals = Object.fromEntries(ids.map((id) => [id, 0]));
    for (let i = 0; i < n; i++) {
      Object.entries(matches[i].goals).forEach(([id, goals]) => { totals[id] += goals; });
    }
    return totals;
  };

  function draw(n, showDelta) {
    const totals = totalsUntil(n);
    // Mais gols primeiro; no empate, ordem alfabética (a mesma regra do card de artilharia)
    const order = [...ids].sort((a, b) => totals[b] - totals[a] || players[a].localeCompare(players[b], 'pt-BR'));
    const leader = Math.max(1, totals[order[0]]);

    order.forEach((id, index) => {
      const row = rows[id];
      const goals = totals[id];
      const position = 1 + ids.filter((other) => totals[other] > goals).length; // empate divide a posição
      const visible = index < TOP;

      row.style.top = `${(visible ? index : TOP) * ROW_HEIGHT}px`;
      row.style.opacity = visible ? 1 : 0;
      row.classList.remove('m1', 'm2', 'm3');
      if (goals > 0 && position <= 3) row.classList.add(`m${position}`);
      row.querySelector('.ps').textContent = goals > 0 ? `${position}º` : '–';
      row.querySelector('.fl').style.width = `${(goals / leader) * 100}%`;
      row.querySelector('.gl').textContent = goals;

      const delta = showDelta && n > 0 ? (matches[n - 1].goals[id] || 0) : 0;
      const deltaTag = row.querySelector('.dl');
      deltaTag.textContent = delta ? `+${delta}` : '';
      deltaTag.classList.toggle('on', delta > 0);
    });

    range.value = n;
    count.textContent = `${n}/${total}`;

    if (n === 0) {
      matchN.textContent = 'INÍCIO DO CAMPEONATO';
      matchScore.textContent = 'Aperte play para ver a evolução';
      matchScorers.textContent = '';
    } else {
      const match = matches[n - 1];
      matchN.textContent = `JOGO ${n} DE ${total} · ${match.date}`;
      matchScore.textContent = match.score;
      matchScorers.textContent = match.scorers || 'Sem gols';
    }
  }

  function setPlaying(playing) {
    clearTimeout(timer);
    timer = null;
    playButton.querySelector('i').className = `bx ${playing ? 'bx-pause' : 'bx-play'}`;
    playButton.setAttribute('aria-label', playing ? 'Pausar' : 'Reproduzir');
    if (playing) tick();
  }

  function tick() {
    if (current >= total) {
      setPlaying(false);
      return;
    }
    current++;
    draw(current, true);
    timer = setTimeout(tick, STEP_MS);
  }

  playButton.addEventListener('click', () => {
    if (timer) {
      setPlaying(false);
      return;
    }
    // No fim, o play recomeça do zero
    if (current >= total) {
      current = 0;
      draw(0, false);
    }
    setPlaying(true);
  });

  // Arrastar a barra pausa e pula direto para o jogo escolhido
  range.addEventListener('input', () => {
    setPlaying(false);
    current = Number(range.value);
    draw(current, true);
  });

  document.querySelector('[data-replay-open]').addEventListener('click', () => {
    current = 0;
    draw(0, false);
    dialog.showModal();
  });

  dialog.querySelector('[data-replay-close]').addEventListener('click', () => dialog.close());
  // Clique no fundo escurecido fecha
  dialog.addEventListener('click', (event) => {
    if (event.target === dialog) dialog.close();
  });
  dialog.addEventListener('close', () => setPlaying(false));
}
