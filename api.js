// ══════════════════════════════════════════════
// api.js  —  Drop-in API layer for FinanceAI
// Replace localStorage calls with these helpers.
//
// Usage:
//   <script src="api.js"></script>
//   Then call API.transactions.list() etc.
// ══════════════════════════════════════════════

const API = (() => {
  const BASE = 'http://localhost/financeai'; // ← change to your server path

  // ── Token storage ──────────────────────────────
  let _token = localStorage.getItem('finai_token') || '';

  function setToken(t) {
    _token = t;
    localStorage.setItem('finai_token', t);
  }

  function clearToken() {
    _token = '';
    localStorage.removeItem('finai_token');
  }

  function isLoggedIn() { return !!_token; }

  // ── Low-level fetch wrapper ────────────────────
  async function req(path, method = 'GET', body = null) {
    const opts = {
      method,
      headers: { 'Content-Type': 'application/json' },
    };
    if (_token) opts.headers['Authorization'] = 'Bearer ' + _token;
    if (body)   opts.body = JSON.stringify(body);

    const res  = await fetch(BASE + '/' + path, opts);
    const json = await res.json();

    if (!json.success) {
      throw new Error(json.error || 'Request failed');
    }
    return json.data;
  }

  // ── Auth ───────────────────────────────────────
  const auth = {
    async register(username, email, password) {
      const data = await req('auth.php?action=register', 'POST', { username, email, password });
      setToken(data.token);
      return data.user;
    },

    async login(email, password) {
      const data = await req('auth.php?action=login', 'POST', { email, password });
      setToken(data.token);
      return data.user;
    },

    logout() { clearToken(); window.location.reload(); },
    isLoggedIn,
  };

  // ── Transactions ───────────────────────────────
  const transactions = {
    /**
     * @param {object} filters  { type, category, from, to, search, limit, offset }
     */
    async list(filters = {}) {
      const qs = new URLSearchParams(filters).toString();
      return req('transactions.php' + (qs ? '?' + qs : ''));
      // Returns: { transactions: [...], summary: { income, expense, balance, count } }
    },

    async create({ type, description, amount, category, date, note = '' }) {
      return req('transactions.php', 'POST', { type, description, amount, category, date, note });
    },

    async update(id, fields) {
      return req(`transactions.php?id=${id}`, 'PUT', fields);
    },

    async remove(id) {
      return req(`transactions.php?id=${id}`, 'DELETE');
    },
  };

  // ── Budget ─────────────────────────────────────
  const budget = {
    async get() {
      return req('budget.php');
      // Returns: { total, savings_target, food, transport, shopping, entertainment }
    },

    async save(budgetObj) {
      return req('budget.php', 'POST', budgetObj);
    },
  };

  // ── Goals ──────────────────────────────────────
  const goals = {
    async list()             { return req('goals.php'); },
    async create(goalObj)    { return req('goals.php', 'POST', goalObj); },
    async update(id, fields) { return req(`goals.php?id=${id}`, 'PUT', fields); },
    async remove(id)         { return req(`goals.php?id=${id}`, 'DELETE'); },
  };

  // ── User / Profile ─────────────────────────────
  const user = {
    async get()              { return req('user.php'); },
    async update(fields)     { return req('user.php', 'PUT', fields); },
  };

  return { auth, transactions, budget, goals, user };
})();


// ══════════════════════════════════════════════
// HOW TO WIRE THIS INTO finance_2_cleaned.html
// ══════════════════════════════════════════════
//
// 1. LOAD DATA ON STARTUP
//    Replace the localStorage `save()`/`load()` block with:
//
//    async function initApp() {
//      if (!API.auth.isLoggedIn()) { showLoginScreen(); return; }
//      const { transactions, summary } = await API.transactions.list();
//      state.transactions = transactions;
//      state.budget       = await API.budget.get();
//      state.goals        = await API.goals.list();
//      refreshDashboard();
//    }
//    document.addEventListener('DOMContentLoaded', initApp);
//
// 2. ADD TRANSACTION  (replace addTransaction())
//    async function addTransaction(tx) {
//      const saved = await API.transactions.create(tx);
//      state.transactions.unshift({ ...tx, id: saved.id });
//      refreshDashboard();
//    }
//
// 3. DELETE TRANSACTION  (replace deleteTransaction())
//    async function deleteTransaction(id) {
//      await API.transactions.remove(id);
//      state.transactions = state.transactions.filter(t => t.id !== id);
//      refreshDashboard();
//    }
//
// 4. SAVE BUDGET  (replace saveBudget())
//    async function saveBudget(b) {
//      state.budget = await API.budget.save(b);
//      refreshDashboard();
//    }
//
// 5. AUTH FORMS  (login / register)
//    async function handleLogin(email, password) {
//      try {
//        const user = await API.auth.login(email, password);
//        initApp();
//      } catch(e) { alert(e.message); }
//    }
