/**
 * Entries Dashboard charts for the Gravity Forms GSheetConnector dashboard tab.
 *
 * Chart.js is enqueued alongside this file, only on the
 * plugin's dashboard screen.
 */
(function () {
  "use strict";

  var lineChart = null;
  var pieChart = null;
  var chartI18n = {};

  var lastLineData = { labels: [], values: [] };

  /**
   * Draws the total (Read + Unread) in the middle of the "Entries by Status"
   * doughnut - Chart.js has no built-in center-text option, so this is a tiny
   * plugin drawn on top of the chart every render. gfgs-chartjs (loaded as a
   * script dependency of this file) is guaranteed to have run first.
   */
  if (typeof Chart !== "undefined") {
    Chart.register({
      id: "gfgsDoughnutCenterText",
      afterDraw: function (chart) {
        if ("doughnut" !== chart.config.type) {
          return;
        }

        var dataset = chart.data.datasets[0] || {};
        var total = (dataset.data || []).reduce(function (sum, value) {
          return sum + (Number(value) || 0);
        }, 0);

        var area = chart.chartArea;
        var centerX = (area.left + area.right) / 2;
        var centerY = (area.top + area.bottom) / 2;

        var ctx = chart.ctx;
        ctx.save();
        ctx.textAlign = "center";
        ctx.textBaseline = "middle";

        ctx.font = "700 26px sans-serif";
        ctx.fillStyle = "#111827";
        ctx.fillText(total.toLocaleString(), centerX, centerY - 10);

        ctx.font = "400 12px sans-serif";
        ctx.fillStyle = "#6b7280";
        ctx.fillText(chartI18n.total || "Total", centerX, centerY + 14);

        ctx.restore();
      },
    });
  }

  // Loader spot next to the "Form" dropdown (gfgs-entries-loader).
  function showLoader(id) {
    var loader = document.getElementById(id);
    if (loader) {
      loader.classList.remove("d-none");
    }
  }

  function hideLoader(id) {
    var loader = document.getElementById(id);
    if (loader) {
      loader.classList.add("d-none");
    }
  }

  document.addEventListener("DOMContentLoaded", function () {
    initCharts();
    initDashboardFormFilter();
  });

  /**
   * Hides the "loading" overlay drawn over each canvas until its first real
   * render - covers the gap between the page painting the (empty) canvas and
   * Chart.js (208KB) finishing its own first draw.
   */
  function hideInitialChartLoaders() {
    ["gfgs-line-chart-loading", "gfgs-pie-chart-loading"].forEach(
      function (id) {
        var loader = document.getElementById(id);
        if (loader) {
          loader.classList.add("is-hidden");
        }
      },
    );
  }

  /**
   * Read the JSON payload the PHP template embedded and render the two charts.
   */
  function initCharts() {
    var dataEl = document.getElementById("gfgs-dashboard-chart-data");
    if (!dataEl || typeof Chart === "undefined") {
      hideInitialChartLoaders();
      return;
    }

    var data;
    try {
      data = JSON.parse(dataEl.textContent);
    } catch (e) {
      hideInitialChartLoaders();
      return;
    }

    chartI18n = data.i18n || {};
    renderCharts(data);
    hideInitialChartLoaders();
  }

  /**
   * (Re)draw the line + doughnut charts from a {labels, values, read, unread}
   * payload. Reused for the initial page-load data and for AJAX refreshes.
   */
  function renderCharts(data) {
    lastLineData = { labels: data.labels || [], values: data.values || [] };
    drawLineChart();

    var pieCanvas = document.getElementById("gfgs-entries-pie-chart");
    if (pieCanvas) {
      var pieLabels = [
        (chartI18n.read || "Read") + " (" + (Number(data.read) || 0) + ")",
        (chartI18n.unread || "Unread") +
          " (" +
          (Number(data.unread) || 0) +
          ")",
      ];

      if (pieChart) {
        pieChart.data.labels = pieLabels;
        pieChart.data.datasets[0].data = [data.read, data.unread];
        pieChart.update();
      } else {
        pieChart = new Chart(pieCanvas.getContext("2d"), {
          type: "doughnut",
          data: {
            labels: pieLabels,
            datasets: [
              {
                data: [data.read, data.unread],
                backgroundColor: ["#10b981", "#f59e0b"],
                borderWidth: 0,
              },
            ],
          },
          options: {
            responsive: true,
            plugins: { legend: { position: "bottom" } },
          },
        });
      }
    }
  }

  /**
   * (Re)draw just the "Entries Over Time" chart from lastLineData as an area
   * chart. An existing instance is updated in place.
   */
  function drawLineChart() {
    var lineCanvas = document.getElementById("gfgs-entries-line-chart");
    if (!lineCanvas) {
      return;
    }

    if (lineChart) {
      lineChart.data.labels = lastLineData.labels;
      lineChart.data.datasets[0].data = lastLineData.values;
      lineChart.update();
      return;
    }

    lineChart = new Chart(lineCanvas.getContext("2d"), {
      type: "line",
      data: {
        labels: lastLineData.labels,
        datasets: [
          {
            label: chartI18n.entries || "Entries",
            data: lastLineData.values,
            borderColor: "#6d28d9",
            backgroundColor: "rgba(109, 40, 217, 0.12)",
            fill: true,
            tension: 0.35,
            pointRadius: 2,
            borderWidth: 2,
          },
        ],
      },
      options: {
        responsive: true,
        plugins: { legend: { display: false } },
        scales: {
          x: { offset: true },
          y: { beginAtZero: true, ticks: { precision: 0 } },
        },
      },
    });
  }

  /**
   * Selecting a form re-fetches the stat counts + chart data (last 30 days)
   * and refreshes the stat cards and both charts in place (no page reload).
   */
  function initDashboardFormFilter() {
    var filterForm = document.getElementById("gfgs-entries-filter-form");
    var nonceField = document.getElementById("gfgs-dashboard-stats-nonce");

    if (!filterForm || !nonceField) {
      return;
    }

    var statEls = {
      total: document.getElementById("gfgs-stat-total"),
      unread: document.getElementById("gfgs-stat-unread"),
      read: document.getElementById("gfgs-stat-read"),
      new_today: document.getElementById("gfgs-stat-new-today"),
    };

    /**
     * Total Entries / Unread link to Gravity Forms' own entries screen, which
     * is always scoped to a single form. Repoint both links at the form the
     * dropdown just selected; "All Forms" (id 0) has no single-screen
     * equivalent in core GF, so it falls back to whichever form the PHP
     * template picked as data-fallback-form-id.
     */
    function updateEntryLinks() {
      var selectedFormId = parseInt(filterForm.value, 10) || 0;

      [
        { link: document.getElementById("gfgs-stat-total-link"), filter: "" },
        {
          link: document.getElementById("gfgs-stat-unread-link"),
          filter: "&filter=unread",
        },
      ].forEach(function (entry) {
        if (!entry.link) {
          return;
        }

        var baseUrl = entry.link.getAttribute("data-base-url");
        var fallbackFormId =
          parseInt(entry.link.getAttribute("data-fallback-form-id"), 10) || 0;
        var targetFormId = selectedFormId || fallbackFormId;

        entry.link.href = baseUrl + targetFormId + entry.filter;
      });
    }

    function refresh(loaderId) {
      loaderId = loaderId || "gfgs-entries-loader";
      showLoader(loaderId);

      var formData = new FormData();
      formData.append("action", "gfgs_dashboard_stats_query");
      formData.append("security", nonceField.value);
      formData.append("form_id", parseInt(filterForm.value, 10) || 0);
      formData.append("period", "last_30_days");

      fetch(window.ajaxurl || "admin-ajax.php", {
        method: "POST",
        body: formData,
        credentials: "same-origin",
      })
        .then(function (res) {
          return res.json();
        })
        .then(function (json) {
          if (!json || !json.success) {
            return;
          }

          var data = json.data;

          Object.keys(statEls).forEach(function (key) {
            if (statEls[key]) {
              statEls[key].textContent = Number(
                data[key] || 0,
              ).toLocaleString();
            }
          });

          renderCharts({
            labels: data.labels,
            values: data.values,
            read: data.read,
            unread: data.unread,
          });
        })
        .catch(function () {})
        .then(function () {
          hideLoader(loaderId);
        });
    }

    filterForm.addEventListener("change", function () {
      updateEntryLinks();
      refresh("gfgs-entries-loader");
    });

  }
})();
