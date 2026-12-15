// ====== SETTINGS ======
const API_URL = "admin_process.php";
const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]')?.content || "";

// Small helper: talk to admin_process.php and always get JSON back
async function api(action, data = null) {
  const options = { credentials: "same-origin" };
  let url = `${API_URL}?action=${action}`;

  if (data && data._method === "GET") {
    url += "&" + new URLSearchParams(data.params).toString();
  } else if (data) {
    const body = new URLSearchParams({ action, ...data });
    options.method = "POST";
    options.headers = { "X-CSRF-Token": CSRF_TOKEN };
    options.body = body;
    url = API_URL;
  }

  const res = await fetch(url, options);
  const json = await res.json().catch(() => ({ ok: false, error: "Bad server response." }));
  if (!json.ok) throw new Error(json.error || "Something went wrong.");
  return json;
}

const money = (n) =>
  "RM " + Number(n).toLocaleString("en-MY", { minimumFractionDigits: 2, maximumFractionDigits: 2 });

// 1. SIDEBAR TAB SWITCHING (unchanged)
const navLinks = document.querySelectorAll(".sidebar .nav-link[data-target]");
const tabViews = document.querySelectorAll(".tab-view");
const pageTitle = document.getElementById("pageTitle");
const pageSubtitle = document.getElementById("pageSubtitle");

const viewTitles = {
  "view-overview": ["Admin Dashboard", "Monitor your store performance at a glance."],
  "view-analytics": ["Sales & Reports", "View daily, weekly, and monthly revenue analytics."],
  "view-products": ["Manage Menu", "Add new drinks, update prices, or delete menu items."],
  "view-members": ["Registered Members", "View registered customer accounts and order counts."]
};

let salesChart = null;

navLinks.forEach(link => {
  link.addEventListener("click", (e) => {
    e.preventDefault();
    const targetId = link.dataset.target;

    navLinks.forEach(item => item.classList.remove("active"));
    link.classList.add("active");

    tabViews.forEach(view => view.classList.toggle("active-view", view.id === targetId));

    if (viewTitles[targetId]) {
      pageTitle.textContent = viewTitles[targetId][0];
      pageSubtitle.textContent = viewTitles[targetId][1];
    }
    if (targetId === "view-analytics" && salesChart) salesChart.resize();
  });
});

// 2. PRODUCT CRUD  (browser -> admin_process.php -> MySQL -> back to the table)
const productForm = document.getElementById("productForm");
const productTableBody = document.querySelector("#productTable tbody");
const saveProdBtn = document.getElementById("saveProdBtn");
let editingRow = null;

// Build a table cell safely (textContent can't run injected HTML)
function cell(text, bold = false) {
  const td = document.createElement("td");
  if (bold) {
    const s = document.createElement("strong");
    s.textContent = text;
    td.appendChild(s);
  } else {
    td.textContent = text;
  }
  return td;
}

function fillProductRow(row, p) {
  row.dataset.id = p.id;
  row.dataset.price = Number(p.price).toFixed(2);
  row.replaceChildren(cell(p.id), cell(p.name, true), cell(p.category), cell(money(p.price)));

  const actions = document.createElement("td");
  actions.className = "no-print";
  actions.innerHTML =
    '<button type="button" class="btn-edit">Edit</button>' +
    '<button type="button" class="btn-delete">Delete</button>';
  row.appendChild(actions);
}

if (productForm && productTableBody) {
  // Rows that PHP printed need their database id (first cell) saved on the row
  productTableBody.querySelectorAll("tr").forEach(row => {
    row.dataset.id = row.cells[0].textContent.trim();
    row.dataset.price = row.cells[3].textContent.replace("RM", "").replace(/,/g, "").trim();
  });

  productForm.addEventListener("submit", async (e) => {
    e.preventDefault();

    const name = document.getElementById("prodName").value.trim();
    const category = document.getElementById("prodCategory").value;
    const price = document.getElementById("prodPrice").value;
    if (!name || isNaN(parseFloat(price))) return;

    saveProdBtn.disabled = true;
    try {
      if (editingRow) {
        const r = await api("product_update", { id: editingRow.dataset.id, name, category, price });
        fillProductRow(editingRow, r.product);
        editingRow = null;
        saveProdBtn.textContent = "+ Add Product";
      } else {
        const r = await api("product_add", { name, category, price });
        const row = productTableBody.insertRow();
        fillProductRow(row, r.product);
      }
      productForm.reset();
    } catch (err) {
      alert(err.message);
    } finally {
      saveProdBtn.disabled = false;
    }
  });

  productTableBody.addEventListener("click", async (e) => {
    const row = e.target.closest("tr");
    if (!row) return;

    if (e.target.classList.contains("btn-delete")) {
      if (!confirm("Remove this drink from the menu?")) return;
      try {
        await api("product_delete", { id: row.dataset.id });
        row.remove();
      } catch (err) {
        alert(err.message);
      }
    } else if (e.target.classList.contains("btn-edit")) {
      editingRow = row;
      document.getElementById("prodName").value = row.cells[1].textContent.trim();
      document.getElementById("prodCategory").value = row.cells[2].textContent.trim();
      document.getElementById("prodPrice").value = row.dataset.price;
      saveProdBtn.textContent = "Update Product";
      document.getElementById("prodName").focus();
    }
  });
}

// 3. SALES CHART  (data comes from MySQL through admin_process.php)
const chartCanvas = document.getElementById("salesChart");
if (chartCanvas && typeof Chart !== "undefined") {
  salesChart = new Chart(chartCanvas.getContext("2d"), {
    type: "bar",
    data: {
      labels: [],
      datasets: [{ label: "Sales Revenue (RM)", data: [], backgroundColor: "#101c38", borderRadius: 8 }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: { display: false },
        tooltip: {
          displayColors: false,
          callbacks: {
            label: (ctx) => `Sales Revenue: RM ${Number(ctx.parsed.y || 0).toFixed(2)}`
          }
        }
      },
      scales: { y: { beginAtZero: true } }
    }
  });
}

function renderTransactions(list) {
  const body = document.querySelector("#transactionTable tbody");
  if (!body) return;
  body.replaceChildren();

  if (list.length === 0) {
    const tr = body.insertRow();
    const td = tr.insertCell();
    td.colSpan = 5;
    td.textContent = "No completed orders in this period.";
    return;
  }
  list.forEach(t => {
    const tr = body.insertRow();
    tr.append(cell("#" + t.id, true), cell(t.member), cell(t.date), cell(t.items), cell(money(t.total), true));
  });
}

async function loadSales(period) {
  try {
    const r = await api("sales", { _method: "GET", params: { period } });
    document.getElementById("kpiRevenue").textContent = money(r.revenue);
    document.getElementById("kpiOrders").textContent = r.orders.toLocaleString();

    if (salesChart) {
      salesChart.data.labels = r.labels;
      salesChart.data.datasets[0].data = r.totals;
      salesChart.update();
    }
    renderTransactions(r.transactions);
  } catch (err) {
    alert(err.message);
  }
}

const periodFilter = document.getElementById("periodFilter");
if (periodFilter) {
  periodFilter.addEventListener("change", (e) => loadSales(e.target.value));
  loadSales(periodFilter.value);   // first load
}

// 4. PRINT / PDF REPORT BUTTON (unchanged)
const printBtn = document.getElementById("printReportBtn");
if (printBtn) printBtn.addEventListener("click", () => window.print());