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

    tabViews.forEach(view => {
      view.classList.toggle("active-view", view.id === targetId);
    });

    if (viewTitles[targetId]) {
      pageTitle.textContent = viewTitles[targetId][0];
      pageSubtitle.textContent = viewTitles[targetId][1];
    }

    if (targetId === "view-analytics" && salesChart) {
      salesChart.resize();
    }
  });
});

// 2. PRODUCT CRUD (create, read, update, delete) for admin dashboard
const productForm = document.getElementById("productForm");
const productTableBody = document.querySelector("#productTable tbody");
const saveProdBtn = document.getElementById("saveProdBtn");
let editingRow = null;

if (productForm && productTableBody) {
  productForm.addEventListener("submit", (e) => {
    e.preventDefault();

    const name = document.getElementById("prodName").value.trim();
    const category = document.getElementById("prodCategory").value;
    const priceVal = parseFloat(document.getElementById("prodPrice").value);

    if (!name || isNaN(priceVal)) return;
    const formattedPrice = priceVal.toFixed(2);

    if (editingRow) {
      editingRow.cells[1].innerHTML = `<strong>${name}</strong>`;
      editingRow.cells[2].textContent = category;
      editingRow.cells[3].textContent = `RM ${formattedPrice}`;
      editingRow = null;
      saveProdBtn.textContent = "+ Add Product";
    } else {
      const nextId = productTableBody.rows.length + 1;
      const row = productTableBody.insertRow();
      row.innerHTML = `
        <td>${nextId}</td>
        <td><strong>${name}</strong></td>
        <td>${category}</td>
        <td>RM ${formattedPrice}</td>
        <td class="no-print">
          <button type="button" class="btn-edit">Edit</button>
          <button type="button" class="btn-delete">Delete</button>
        </td>
      `;
    }

    productForm.reset();
  });

  productTableBody.addEventListener("click", (e) => {
    const row = e.target.closest("tr");
    if (!row) return;

    if (e.target.classList.contains("btn-delete")) {
      if (confirm("Remove this drink from the menu?")) {
        row.remove();
      }
    } else if (e.target.classList.contains("btn-edit")) {
      editingRow = row;
      document.getElementById("prodName").value = row.cells[1].textContent.trim();
      document.getElementById("prodCategory").value = row.cells[2].textContent.trim();
      document.getElementById("prodPrice").value = row.cells[3].textContent.replace("RM ", "").trim();
      saveProdBtn.textContent = "Update Product";
      document.getElementById("prodName").focus();
    }
  });
}

// 3. CHART.JS ANALYTICS
const analyticsData = {
  daily: {
    labels: ["Mon", "Tue", "Wed", "Thu", "Fri", "Sat", "Sun"],
    totals: [145.50, 198.00, 176.20, 210.40, 265.80, 230.10, 194.50],
    revenue: "RM 1,420.50",
    orders: "112"
  },
  weekly: {
    labels: ["Week 1", "Week 2", "Week 3", "Week 4"],
    totals: [1280.00, 1540.50, 1420.50, 1790.20],
    revenue: "RM 6,031.20",
    orders: "468"
  },
  monthly: {
    labels: ["Aug", "Sep", "Oct", "Nov", "Dec"],
    totals: [4850.00, 5320.40, 5890.00, 6120.80, 6450.50],
    revenue: "RM 28,631.70",
    orders: "2,240"
  }
};

const chartCanvas = document.getElementById("salesChart");
if (chartCanvas && typeof Chart !== "undefined") {
  salesChart = new Chart(chartCanvas.getContext("2d"), {
    type: "bar",
    data: {
      labels: analyticsData.daily.labels,
      datasets: [{
        label: "Sales Revenue (RM)",
        data: analyticsData.daily.totals,
        backgroundColor: "#101c38",
        borderRadius: 8
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: { display: false },
        tooltip: {
          displayColors: false,
          callbacks: {
            label: function (context) {
              const value = Number(context.parsed.y || 0).toFixed(2);
              return `Sales Revenue: RM ${value}`;
            }
          }
        }
      },
      scales: { y: { beginAtZero: true } }
    }
  });
}

const periodFilter = document.getElementById("periodFilter");
if (periodFilter) {
  periodFilter.addEventListener("change", (e) => {
    const dataset = analyticsData[e.target.value];
    document.getElementById("kpiRevenue").textContent = dataset.revenue;
    document.getElementById("kpiOrders").textContent = dataset.orders;

    if (salesChart) {
      salesChart.data.labels = dataset.labels;
      salesChart.data.datasets[0].data = dataset.totals;
      salesChart.update();
    }
  });
}

// 4. PRINT / PDF REPORT BUTTON
const printBtn = document.getElementById("printReportBtn");
if (printBtn) {
  printBtn.addEventListener("click", () => window.print());
}