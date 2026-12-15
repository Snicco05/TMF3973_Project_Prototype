// 1. SIDEBAR TAB SWITCHING
const navLinks = document.querySelectorAll(".sidebar .nav-link[data-target]");
const tabViews = document.querySelectorAll(".tab-view");
const pageTitle = document.getElementById("pageTitle");
const pageSubtitle = document.getElementById("pageSubtitle");

//dynamic header text mapped to each sidebar section id
const viewTitles = {
  "view-overview": ["Admin Dashboard", "Monitor your store performance at a glance."],
  "view-analytics": ["Sales & Reports", "View daily, weekly, and monthly revenue analytics."],
  "view-products": ["Manage Menu", "Add new drinks, update prices, or delete menu items."],
  "view-members": ["Registered Members", "View registered customer accounts and order counts."]
};

let salesChart = null;

navLinks.forEach(link => {
  link.addEventListener("click", (e) => {
    e.preventDefault(); //prevent # anchor jump
    const targetId = link.dataset.target;

    //highlight only the clicked sidebar link
    navLinks.forEach(item => item.classList.remove("active"));
    link.classList.add("active");

    //show only the corresponding tab view
    tabViews.forEach(view => {
      view.classList.toggle("active-view", view.id === targetId);
    });

    //update the top greeting title and subtitle
    if (viewTitles[targetId]) {
      pageTitle.textContent = viewTitles[targetId][0];
      pageSubtitle.textContent = viewTitles[targetId][1];
    }

    //recalculate chart size when switching to analytics view (if chart exists)
    if (targetId === "view-analytics" && salesChart) {
      salesChart.resize();
    }
  });
});

// 2. EDIT BUTTON PRE-FILL (Submits normally to admin_process.php)
const productTableBody = document.querySelector("#productTable tbody");
if (productTableBody) {
  productTableBody.addEventListener("click", (e) => {
    if (!e.target.classList.contains("btn-edit")) return;
    const row = e.target.closest("tr");
    if (!row) return;

    //switch form mode from create to update and populate inputs from row data -> attributes
    document.getElementById("formAction").value = "update";
    document.getElementById("editProdId").value = row.dataset.id;
    document.getElementById("prodName").value = row.dataset.name;
    document.getElementById("prodCategory").value = row.dataset.category;
    document.getElementById("prodDesc").value = row.dataset.desc;
    document.getElementById("prodPrice").value = row.dataset.price;
    document.getElementById("saveProdBtn").textContent = "Update Product";
    document.getElementById("prodName").focus();
  });
}

// 3. CHART.JS DYNAMIC ANALYTICS FROM MYSQL
const chartCanvas = document.getElementById("salesChart");
if (chartCanvas && typeof Chart !== "undefined") {
  salesChart = new Chart(chartCanvas.getContext("2d"), {
    type: "bar",
    data: {
      labels: ["Loading..."],
      datasets: [{
        label: "Sales Revenue (RM)",
        data: [0],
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
            //format hover tooltip as RM currency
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

  //load initial daily revenue data from mysql on page load
  loadAnalytics("daily");
}

async function loadAnalytics(period) {
  try {
    const res = await fetch(`admin_process.php?action=analytics&period=${encodeURIComponent(period)}`);
    if (!res.ok) return;
    const data = await res.json();

    //update kpi cards above the chart
    document.getElementById("kpiRevenue").textContent = data.revenue;
    document.getElementById("kpiOrders").textContent = data.orders;

    //update chart.js labels and bar heights smoothly
    if (salesChart) {
      salesChart.data.labels = data.labels;
      salesChart.data.datasets[0].data = data.totals;
      salesChart.update();
    }
  } catch (err) {
    console.error("Analytics fetch failed:", err);
  }
}

//refetch analytics whenever the admin changes daily/weekly/monthly
const periodFilter = document.getElementById("periodFilter");
if (periodFilter) {
  periodFilter.addEventListener("change", (e) => loadAnalytics(e.target.value));
}

// 4. PRINT / PDF REPORT BUTTON
//trigger browser print dialog; 
const printBtn = document.getElementById("printReportBtn");
if (printBtn) {
  printBtn.addEventListener("click", () => window.print());
}