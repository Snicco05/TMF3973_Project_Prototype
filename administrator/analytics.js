const API_URL = "admin_process.php";

async function api(action, formDataOrParams = null, isGet = false) {
    const options = { credentials: "same-origin" };
    let url = API_URL;

    if (isGet) {
        const qs = new URLSearchParams({ action, ...(formDataOrParams || {}) });
        url = `${API_URL}?${qs.toString()}`;
    } else {
        const fd = formDataOrParams instanceof FormData ? formDataOrParams : new FormData();
        fd.set("action", action);
        options.method = "POST";
        options.body = fd;
    }

    const res = await fetch(url, options);
    const json = await res.json().catch(() => ({ ok: false, error: "Bad server response." }));
    if (!json.ok) throw new Error(json.error || "Something went wrong.");
    return json;
}

const money = (n) =>
    "RM " + Number(n).toLocaleString("en-MY", { minimumFractionDigits: 2, maximumFractionDigits: 2 });

// 1. SIDEBAR TAB SWITCHING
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

// 2. PRODUCT CRUD (Synced with 6-column table: Photo, Name, Category, Description, Price, Actions)
const productForm = document.getElementById("productForm");
const productTableBody = document.querySelector("#productTable tbody");
const saveProdBtn = document.getElementById("saveProdBtn");
let editingRow = null;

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
    row.dataset.name = p.name;
    row.dataset.category = p.category;
    row.dataset.desc = p.description;
    row.dataset.price = Number(p.price).toFixed(2);

    const imgTd = document.createElement("td");
    const img = document.createElement("img");
    img.className = "prod-thumb";
    img.src = "../registered_member/assets/" + p.image;
    img.alt = p.name;
    imgTd.appendChild(img);

    const actions = document.createElement("td");
    actions.className = "no-print";
    actions.innerHTML =
        '<button type="button" class="btn-edit">Edit</button>' +
        '<button type="button" class="btn-delete">Delete</button>';

    row.replaceChildren(
        imgTd,
        cell(p.name, true),
        cell(p.category),
        cell(p.description),
        cell(money(p.price)),
        actions
    );
}
//when editing price immediately update the row's data-price and visible cell
if (productForm && productTableBody) {
    productForm.addEventListener("submit", async (e) => {
        e.preventDefault();
        saveProdBtn.disabled = true;
        const fd = new FormData(productForm);

        try {
            if (editingRow) {
                fd.set("product_id", editingRow.dataset.id);
                const r = await api("product_update", fd);
                fillProductRow(editingRow, r.product);
                editingRow = null;
                saveProdBtn.textContent = "+ Add Product";
                alert(`Updated "${r.product.name}" to ${money(r.product.price)}. Customers will see this live price immediately.`);
            } else {
                const r = await api("product_add", fd);
                const row = productTableBody.insertRow();
                fillProductRow(row, r.product);
                alert(`Added "${r.product.name}" (${money(r.product.price)}).`);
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
            e.preventDefault();
            if (!confirm("Remove this drink from the menu?")) return;
            try {
                const fd = new FormData();
                fd.set("product_id", row.dataset.id);
                await api("product_delete", fd);
                if (editingRow === row) {
                    editingRow = null;
                    productForm.reset();
                    saveProdBtn.textContent = "+ Add Product";
                }
                row.remove();
            } catch (err) {
                alert(err.message);
            }
        } else if (e.target.classList.contains("btn-edit")) {
            editingRow = row;
            document.getElementById("prodName").value = row.dataset.name || row.cells[1].textContent.trim();
            document.getElementById("prodCategory").value = row.dataset.category || row.cells[2].textContent.trim();
            document.getElementById("prodDesc").value = row.dataset.desc || row.cells[3].textContent.trim();
            document.getElementById("prodPrice").value = row.dataset.price;
            saveProdBtn.textContent = "Update Product";
            document.getElementById("prodPrice").focus();
        }
    });
}

// 3. SALES CHART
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
        tr.append(
            cell("#" + t.id, true),
            cell(t.member),
            cell(t.date),
            cell(t.items),
            cell(money(t.total), true)
        );
    });
}

async function loadSales(period) {
    try {
        const r = await api("sales", { period }, true);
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
    loadSales(periodFilter.value);
}

// 4. PRINT / PDF REPORT BUTTON
const printBtn = document.getElementById("printReportBtn");
if (printBtn) printBtn.addEventListener("click", () => window.print());