/* ============================================================================
   CoinNest Demo — Client-Side Interactivity (Vanilla JS, Zero Dependencies)
   Handles menus, toasts, live CoinGecko polling, SVG charts, watchlist,
   virtual trade order calculator, and quick trade API calls.
   ============================================================================ */
(() => {
  'use strict';

  const csrfMeta = document.querySelector('meta[name="csrf-token"]');
  const csrfToken = csrfMeta ? csrfMeta.getAttribute('content') : '';
  const rootEl = document.documentElement;
  const currency = rootEl.dataset.currency || 'INR';
  const usdRate = Math.max(1, Number(rootEl.dataset.usdRate || 84));

  const fmtMoney = (inr, dec = null) => {
    const val = currency === 'USD' ? Number(inr) / usdRate : Number(inr);
    const d = dec !== null ? dec : (Math.abs(val) < 100 ? 2 : 0);
    const sign = val < 0 ? '-' : '';
    const abs = Math.abs(val);
    if (currency === 'USD') {
      return `${sign}$${abs.toLocaleString('en-US', { minimumFractionDigits: d, maximumFractionDigits: d })}`;
    }
    return `${sign}₹${abs.toLocaleString('en-IN', { minimumFractionDigits: d, maximumFractionDigits: d })}`;
  };

  const fmtQty = q => {
    const n = Number(q);
    if (!n) return '0';
    return n >= 1 ? n.toFixed(4).replace(/\.?0+$/, '') : n.toFixed(8).replace(/\.?0+$/, '');
  };

  const showToast = (msg, type = 'success') => {
    const safeType = type === 'error' ? 'error' : (type === 'info' ? 'info' : 'success');
    document.querySelectorAll('.toast-wrap').forEach(w => w.remove());
    const wrap = document.createElement('div');
    wrap.className = 'toast-wrap';
    wrap.setAttribute('role', 'status');

    const toast = document.createElement('div');
    toast.className = `toast toast-${safeType}`;

    const icon = document.createElement('span');
    icon.className = 'material-symbols-outlined';
    icon.setAttribute('aria-hidden', 'true');
    icon.textContent = safeType === 'error' ? 'error' : (safeType === 'info' ? 'info' : 'check_circle');

    const text = document.createElement('span');
    text.textContent = String(msg);

    const closeBtn = document.createElement('button');
    closeBtn.type = 'button';
    closeBtn.className = 'toast-close';
    closeBtn.setAttribute('aria-label', 'Dismiss');
    closeBtn.textContent = '\u00D7';

    toast.append(icon, text, closeBtn);
    wrap.appendChild(toast);
    document.body.appendChild(wrap);
    const close = () => wrap.remove();
    closeBtn.addEventListener('click', close);
    setTimeout(close, 4500);
  };

  /* 1. Auto-dismiss server flash toast */
  document.querySelectorAll('.toast-wrap').forEach(w => {
    w.querySelector('.toast-close')?.addEventListener('click', () => w.remove());
    setTimeout(() => w.remove(), 5000);
  });

  /* 2. Mobile menu drawer */
  const menuBtn = document.querySelector('[data-menu-toggle]');
  const mobileNav = document.querySelector('.mobile-nav');
  if (menuBtn && mobileNav) {
    menuBtn.addEventListener('click', () => {
      const open = mobileNav.classList.toggle('open');
      menuBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
  }

  /* 3. Password visibility toggle */
  document.querySelectorAll('[data-pw-toggle]').forEach(btn => {
    btn.addEventListener('click', () => {
      const input = btn.parentElement?.querySelector('input');
      if (!input) return;
      const show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      const ic = btn.querySelector('.material-symbols-outlined');
      if (ic) ic.textContent = show ? 'visibility_off' : 'visibility';
    });
  });

  /* 4. SVG Area Chart Renderer (shared by Dashboard & Trade pages) */
  const drawAreaChart = (svgEl, points, color = '#947DFF', gradId = 'cnGrad') => {
    if (!svgEl || !Array.isArray(points) || points.length < 2) return;
    const vals = points.map(p => (Array.isArray(p) ? Number(p[1]) : Number(p)));
    const min = Math.min(...vals);
    const max = Math.max(...vals);
    const range = (max - min) || (Math.abs(max) * 0.02) || 1;
    const W = 680;
    const H = 220;
    const padT = 18;
    const padB = 22;

    const coords = vals.map((v, i) => {
      const x = (i / (vals.length - 1)) * W;
      const y = H - padB - ((v - min) / range) * (H - padT - padB);
      return [x, y];
    });
    const lineD = coords.map((c, i) => `${i === 0 ? 'M' : 'L'}${c[0].toFixed(1)},${c[1].toFixed(1)}`).join(' ');
    const areaD = `${lineD} L${W},${H} L0,${H} Z`;
    const last = coords[coords.length - 1];

    svgEl.innerHTML = `
      <defs>
        <linearGradient id="${gradId}" x1="0" y1="0" x2="0" y2="1">
          <stop offset="0%" stop-color="${color}" stop-opacity="0.28"></stop>
          <stop offset="100%" stop-color="${color}" stop-opacity="0"></stop>
        </linearGradient>
      </defs>
      <line x1="0" y1="48" x2="${W}" y2="48" stroke="#2B3041" stroke-dasharray="4 4" stroke-width="1"></line>
      <line x1="0" y1="108" x2="${W}" y2="108" stroke="#2B3041" stroke-dasharray="4 4" stroke-width="1"></line>
      <line x1="0" y1="168" x2="${W}" y2="168" stroke="#2B3041" stroke-dasharray="4 4" stroke-width="1"></line>
      <path d="${areaD}" fill="url(#${gradId})"></path>
      <path d="${lineD}" fill="none" stroke="${color}" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"></path>
      <circle cx="${last[0].toFixed(1)}" cy="${last[1].toFixed(1)}" r="5" fill="#22C55E" stroke="#0B1020" stroke-width="2"></circle>
    `;
  };

  /* 5. Dashboard Interactive Chart (fetches cached CoinGecko history) */
  const dashSvg = document.getElementById('dash-chart-svg');
  if (dashSvg) {
    let activeCoin = dashSvg.dataset.coin || 'usd-coin';
    let activeDays = '30';
    const dashAxis = document.getElementById('dash-chart-axis');
    const dashLabel = document.getElementById('dash-chart-label');

    const loadDashChart = async () => {
      try {
        const res = await fetch(`api/chart.php?coin=${encodeURIComponent(activeCoin)}&days=${encodeURIComponent(activeDays)}`);
        const data = await res.json();
        if (!data.ok || !data.prices) return;
        const first = data.prices[0][1];
        const last = data.prices[data.prices.length - 1][1];
        const up = last >= first;
        drawAreaChart(dashSvg, data.prices, up ? '#947DFF' : '#EF4444', 'dashAreaGrad');
        if (dashAxis && data.prices.length >= 2) {
          const idxs = [0, 0.25, 0.5, 0.75, 1].map(f => Math.floor(f * (data.prices.length - 1)));
          dashAxis.innerHTML = idxs.map(i => {
            const d = new Date(data.prices[i][0]);
            const lbl = activeDays === '1'
              ? d.toLocaleTimeString('en-IN', { hour: '2-digit', minute: '2-digit' })
              : d.toLocaleDateString('en-IN', { day: '2-digit', month: 'short' });
            return `<span>${lbl}</span>`;
          }).join('');
        }
        if (dashLabel) {
          const pct = first > 0 ? (((last - first) / first) * 100).toFixed(2) : '0.00';
          dashLabel.textContent = `${up ? '+' : ''}${pct}% (${activeDays === '1' ? '24h' : activeDays + 'd'}) • ${fmtMoney(last, 2)}`;
          dashLabel.className = `label-sm tabular-nums ${up ? 'text-gain' : 'text-loss'}`;
        }
      } catch (err) {
        // Keep existing chart gracefully
      }
    };

    document.querySelectorAll('[data-dash-coin]').forEach(btn => {
      btn.addEventListener('click', () => {
        activeCoin = btn.dataset.dashCoin;
        document.querySelectorAll('[data-dash-coin]').forEach(b => b.classList.toggle('active', b === btn));
        loadDashChart();
      });
    });
    document.querySelectorAll('[data-dash-days]').forEach(btn => {
      btn.addEventListener('click', () => {
        activeDays = btn.dataset.dashDays;
        document.querySelectorAll('[data-dash-days]').forEach(b => b.classList.toggle('active', b === btn));
        loadDashChart();
      });
    });
    loadDashChart();
  }

  /* 6. Trade Page Chart */
  const tradeSvg = document.getElementById('trade-chart-svg');
  if (tradeSvg) {
    const coinSlug = tradeSvg.dataset.coin || 'usd-coin';
    const tradeAxis = document.getElementById('trade-chart-axis');
    let tDays = '7';
    const loadTradeChart = async () => {
      try {
        const res = await fetch(`api/chart.php?coin=${encodeURIComponent(coinSlug)}&days=${encodeURIComponent(tDays)}`);
        const data = await res.json();
        if (!data.ok || !data.prices) return;
        const up = data.prices[data.prices.length - 1][1] >= data.prices[0][1];
        drawAreaChart(tradeSvg, data.prices, up ? '#22C55E' : '#EF4444', 'tradeAreaGrad');
        if (tradeAxis && data.prices.length >= 2) {
          const idxs = [0, 0.25, 0.5, 0.75, 1].map(f => Math.floor(f * (data.prices.length - 1)));
          tradeAxis.innerHTML = idxs.map(i => {
            const d = new Date(data.prices[i][0]);
            return `<span>${tDays === '1'
              ? d.toLocaleTimeString('en-IN', { hour: '2-digit', minute: '2-digit' })
              : d.toLocaleDateString('en-IN', { day: '2-digit', month: 'short' })}</span>`;
          }).join('');
        }
      } catch (err) { /* ignore transient error */ }
    };
    document.querySelectorAll('[data-trade-days]').forEach(btn => {
      btn.addEventListener('click', () => {
        tDays = btn.dataset.tradeDays;
        document.querySelectorAll('[data-trade-days]').forEach(b => b.classList.toggle('active', b === btn));
        loadTradeChart();
      });
    });
    loadTradeChart();
  }

  /* 7. Markets Page: Search + Filter Tabs + Watchlist Star Toggle */
  const mktSearch = document.getElementById('market-search');
  const mktRows = Array.from(document.querySelectorAll('[data-market-row]'));
  let mktFilter = 'all';

  const applyMarketFilter = () => {
    const q = (mktSearch?.value || '').trim().toLowerCase();
    mktRows.forEach(row => {
      const matchQ = !q || (row.dataset.name || '').includes(q);
      const matchF =
        mktFilter === 'all' ||
        (mktFilter === 'watchlist' && row.dataset.watchlist === '1') ||
        (mktFilter === 'gainers' && row.dataset.trend === 'gain') ||
        (mktFilter === 'losers' && row.dataset.trend === 'loss');
      row.classList.toggle('hidden', !(matchQ && matchF));
    });
  };
  mktSearch?.addEventListener('input', applyMarketFilter);
  document.querySelectorAll('[data-mkt-filter]').forEach(btn => {
    btn.addEventListener('click', () => {
      mktFilter = btn.dataset.mktFilter;
      document.querySelectorAll('[data-mkt-filter]').forEach(b => b.classList.toggle('active', b === btn));
      applyMarketFilter();
    });
  });

  document.querySelectorAll('[data-watchlist-toggle]').forEach(btn => {
    btn.addEventListener('click', async () => {
      const coinId = Number(btn.dataset.watchlistToggle);
      try {
        const res = await fetch('api/watchlist.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrfToken },
          body: JSON.stringify({ coin_id: coinId, csrf_token: csrfToken }),
        });
        const data = await res.json();
        if (!res.ok || !data.ok) {
          showToast(data.error || 'Please log in to save your watchlist.', 'error');
          return;
        }
        const active = !!data.watchlisted;
        btn.classList.toggle('active', active);
        const icon = btn.querySelector('.material-symbols-outlined');
        if (icon) icon.textContent = active ? 'star' : 'star_outline';
        const row = btn.closest('[data-market-row]');
        if (row) row.dataset.watchlist = active ? '1' : '0';
        applyMarketFilter();
        showToast(active ? 'Added to watchlist' : 'Removed from watchlist', 'success');
      } catch (err) {
        showToast('Could not update watchlist.', 'error');
      }
    });
  });

  /* 8. Quick / Full Virtual Order Calculator & Submission */
  document.querySelectorAll('[data-order-widget]').forEach(widget => {
    const sideBtns = widget.querySelectorAll('[data-order-side]');
    const amountInput = widget.querySelector('[data-order-amount]');
    const coinSelect = widget.querySelector('[data-order-coin]');
    const estQtyEl = widget.querySelector('[data-est-qty]');
    const estFeeEl = widget.querySelector('[data-est-fee]');
    const estTotalEl = widget.querySelector('[data-est-total]');
    const submitBtn = widget.querySelector('[data-order-submit]');
    const cashSpan = widget.querySelector('[data-cash-avail]');
    const feeRate = Number(widget.dataset.feeRate || 0.001);

    let side = widget.dataset.initialSide === 'sell' ? 'sell' : 'buy';
    let cashInr = Number(widget.dataset.cashInr || 0);

    const getCoinMeta = () => {
      if (coinSelect) {
        const opt = coinSelect.options[coinSelect.selectedIndex];
        return {
          id: Number(opt.value),
          symbol: opt.dataset.symbol || 'USDC',
          price: Number(opt.dataset.price || 0),
          held: Number(opt.dataset.held || 0),
        };
      }
      return {
        id: Number(widget.dataset.coinId || 0),
        symbol: widget.dataset.symbol || 'USDC',
        price: Number(widget.dataset.price || 0),
        held: Number(widget.dataset.held || 0),
      };
    };

    const recalc = () => {
      const coin = getCoinMeta();
      const amt = Math.max(0, Number(amountInput?.value || 0));
      const qty = coin.price > 0 ? amt / coin.price : 0;
      const fee = amt * feeRate;
      const total = side === 'buy' ? amt + fee : Math.max(0, amt - fee);

      if (estQtyEl) estQtyEl.textContent = `${fmtQty(qty)} ${coin.symbol}`;
      if (estFeeEl) estFeeEl.textContent = fmtMoney(fee, 2);
      if (estTotalEl) estTotalEl.textContent = fmtMoney(total, 2);
      if (submitBtn) {
        submitBtn.textContent = side === 'buy'
          ? `Demo Buy ${coin.symbol}`
          : `Demo Sell ${coin.symbol}`;
        submitBtn.className = side === 'buy'
          ? 'btn btn-primary btn-lg btn-block'
          : 'btn btn-danger btn-lg btn-block';
      }
    };

    sideBtns.forEach(btn => {
      btn.addEventListener('click', () => {
        side = btn.dataset.orderSide;
        sideBtns.forEach(b => {
          const isAct = b === btn;
          b.classList.toggle('active', isAct && side === 'buy');
          b.classList.toggle('sell-active', isAct && side === 'sell');
          b.setAttribute('aria-selected', isAct ? 'true' : 'false');
        });
        recalc();
      });
    });

    widget.querySelectorAll('[data-amount-preset]').forEach(chip => {
      chip.addEventListener('click', () => {
        const coin = getCoinMeta();
        if (chip.dataset.amountPreset === 'max') {
          amountInput.value = side === 'buy'
            ? Math.max(0, Math.floor(cashInr / (1 + feeRate)))
            : Math.max(0, Math.floor(coin.held * coin.price * 100) / 100);
        } else {
          amountInput.value = chip.dataset.amountPreset;
        }
        recalc();
      });
    });

    amountInput?.addEventListener('input', recalc);
    coinSelect?.addEventListener('change', recalc);
    recalc();

    widget.addEventListener('submit', async e => {
      e.preventDefault();
      const coin = getCoinMeta();
      const amt = Number(amountInput?.value || 0);
      if (!amt || amt < 10) {
        showToast('Enter at least ₹10 for a demo order.', 'error');
        return;
      }
      submitBtn.disabled = true;
      try {
        const res = await fetch('api/trade.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrfToken },
          body: JSON.stringify({ coin_id: coin.id, side, amount_inr: amt, csrf_token: csrfToken }),
        });
        const data = await res.json();
        if (!res.ok || !data.ok) {
          showToast(data.error || 'Demo order failed.', 'error');
          submitBtn.disabled = false;
          return;
        }
        showToast(data.message, 'success');
        cashInr = Number(data.new_balance);
        const headerCash = document.getElementById('header-cash-balance');
        if (headerCash) headerCash.textContent = fmtMoney(cashInr, 0);
        if (cashSpan) cashSpan.textContent = fmtMoney(cashInr, 2);
        // Reload shortly so holdings, P&L, and transaction list refresh from MySQL
        setTimeout(() => window.location.reload(), 900);
      } catch (err) {
        showToast('Network error. Please try again.', 'error');
        submitBtn.disabled = false;
      }
    });
  });

  /* 9. Buy / Sell Page: Coin Card Quick-Pick -> sync ticket dropdown & side */
  const bsTicket = document.getElementById('buysell-ticket');
  if (bsTicket) {
    const coinSelect = bsTicket.querySelector('[data-order-coin]');
    const cards = document.querySelectorAll('[data-pick-coin]');
    const selectCoin = (coinId, side = null) => {
      if (coinSelect) {
        coinSelect.value = String(coinId);
        coinSelect.dispatchEvent(new Event('change', { bubbles: true }));
      }
      cards.forEach(card => card.classList.toggle('selected', card.dataset.pickCoin === String(coinId)));
      if (side) {
        const sideBtn = bsTicket.querySelector(`[data-order-side="${side}"]`);
        sideBtn?.click();
      }
    };

    cards.forEach(card => {
      card.addEventListener('click', e => {
        if (e.target.closest('[data-quick-pick]')) return;
        selectCoin(card.dataset.pickCoin);
      });
      card.addEventListener('keydown', e => {
        if (e.key === 'Enter' || e.key === ' ') {
          e.preventDefault();
          selectCoin(card.dataset.pickCoin);
        }
      });
    });

    document.querySelectorAll('[data-quick-pick]').forEach(btn => {
      btn.addEventListener('click', () => {
        selectCoin(btn.dataset.quickPick, btn.dataset.pickSide);
        if (window.innerWidth <= 1024) {
          bsTicket.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
      });
    });
  }

  /* 10. Live Background Price Refresh (every 60s on Markets / Dashboard) */
  if (document.querySelector('[data-live-prices]')) {
    const refreshPrices = async () => {
      try {
        const res = await fetch('api/prices.php');
        const data = await res.json();
        if (!data.ok || !Array.isArray(data.coins)) return;
        data.coins.forEach(c => {
          document.querySelectorAll(`[data-price-inr="${c.id}"]`).forEach(el => {
            el.textContent = fmtMoney(c.price_inr, c.price_inr < 100 ? 2 : 0);
          });
          document.querySelectorAll(`[data-change-24h="${c.id}"]`).forEach(el => {
            const up = Number(c.change_24h) >= 0;
            el.textContent = `${up ? '+' : ''}${Number(c.change_24h).toFixed(2)}%`;
            el.className = `badge ${up ? 'badge-gain' : 'badge-loss'} tabular-nums`;
          });
          document.querySelectorAll(`[data-order-coin] option[value="${c.id}"]`).forEach(opt => {
            opt.dataset.price = String(c.price_inr);
          });
          document.querySelectorAll(`[data-order-widget][data-coin-id="${c.id}"]`).forEach(w => {
            w.dataset.price = String(c.price_inr);
          });
        });
      } catch (err) { /* ignore silent poll error */ }
    };
    setInterval(refreshPrices, 60000);
  }
})();
