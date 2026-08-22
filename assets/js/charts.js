(function () {
    "use strict";

    var PALETTE_LIGHT = ["#1d4ed8", "#0e7490", "#b8860f", "#b23a5f", "#0f7a52", "#3b6ef0", "#7c5cbf", "#c2703a", "#1a3d66", "#64748b"];
    var PALETTE_DARK = ["#6d95ff", "#35a8c6", "#e8b944", "#e0708f", "#35c08a", "#9db6ff", "#b795ea", "#e0965e", "#8fa7cc", "#93a4bd"];

    var instances = [];
    var payloadData = null;

    function isDark() {
        return document.documentElement.getAttribute("data-theme") === "dark";
    }

    function theme() {
        var dark = isDark();
        return {
            palette: dark ? PALETTE_DARK : PALETTE_LIGHT,
            font: dark ? "#93a4bd" : "#64748b",
            grid: dark ? "rgba(147, 164, 189, 0.14)" : "rgba(100, 116, 139, 0.14)",
            tooltip: dark ? "#050d1a" : "#0b2038",
            surface: dark ? "#101d30" : "#ffffff",
            bar: dark ? "rgba(109, 149, 255, 0.85)" : "rgba(29, 78, 216, 0.82)",
            barHover: dark ? "#9db6ff" : "#1739a8",
            line: dark ? "#35a8c6" : "#0e7490",
            lineFill: dark ? "rgba(53, 168, 198, 0.18)" : "rgba(14, 116, 144, 0.13)",
            male: dark ? "rgba(109, 149, 255, 0.85)" : "rgba(29, 78, 216, 0.82)",
            female: dark ? "rgba(224, 112, 143, 0.85)" : "rgba(178, 58, 95, 0.82)"
        };
    }

    function payload() {
        var holder = document.getElementById("chart-data");
        if (!holder) {
            return null;
        }
        try {
            return JSON.parse(holder.textContent);
        } catch (error) {
            return null;
        }
    }

    function canvas(id) {
        var element = document.getElementById(id);
        return element ? element.getContext("2d") : null;
    }

    function register(chart) {
        instances.push(chart);
        return chart;
    }

    function baseOptions(extra) {
        var t = theme();
        var options = {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    labels: {
                        color: t.font,
                        boxWidth: 11,
                        boxHeight: 11,
                        usePointStyle: true,
                        font: { size: 11 }
                    }
                },
                tooltip: {
                    backgroundColor: t.tooltip,
                    padding: 10,
                    titleFont: { size: 12 },
                    bodyFont: { size: 12 },
                    cornerRadius: 8
                }
            },
            scales: {
                x: {
                    grid: { color: t.grid, drawBorder: false },
                    ticks: { color: t.font, font: { size: 11 } }
                },
                y: {
                    grid: { color: t.grid, drawBorder: false },
                    ticks: { color: t.font, font: { size: 11 }, precision: 0 },
                    beginAtZero: true
                }
            }
        };
        return Object.assign(options, extra || {});
    }

    function circularOptions() {
        var t = theme();
        return {
            responsive: true,
            maintainAspectRatio: false,
            cutout: "58%",
            plugins: {
                legend: {
                    position: "bottom",
                    labels: {
                        color: t.font,
                        boxWidth: 10,
                        boxHeight: 10,
                        usePointStyle: true,
                        padding: 14,
                        font: { size: 11 }
                    }
                },
                tooltip: {
                    backgroundColor: t.tooltip,
                    cornerRadius: 8,
                    padding: 10
                }
            }
        };
    }

    function drawDoughnut(id, labels, values) {
        var context = canvas(id);
        if (!context || !labels.length) {
            return;
        }
        var t = theme();
        register(new Chart(context, {
            type: "doughnut",
            data: {
                labels: labels,
                datasets: [{
                    data: values,
                    backgroundColor: t.palette,
                    borderWidth: 3,
                    borderColor: t.surface
                }]
            },
            options: circularOptions()
        }));
    }

    function drawBar(id, labels, values, label, horizontal) {
        var context = canvas(id);
        if (!context || !labels.length) {
            return;
        }
        var t = theme();
        register(new Chart(context, {
            type: "bar",
            data: {
                labels: labels,
                datasets: [{
                    label: label,
                    data: values,
                    backgroundColor: t.bar,
                    hoverBackgroundColor: t.barHover,
                    borderRadius: 6,
                    maxBarThickness: 32
                }]
            },
            options: baseOptions({
                indexAxis: horizontal ? "y" : "x",
                plugins: { legend: { display: false } }
            })
        }));
    }

    function drawLine(id, labels, values, label) {
        var context = canvas(id);
        if (!context || !labels.length) {
            return;
        }
        var t = theme();
        register(new Chart(context, {
            type: "line",
            data: {
                labels: labels,
                datasets: [{
                    label: label,
                    data: values,
                    borderColor: t.line,
                    backgroundColor: t.lineFill,
                    fill: true,
                    tension: 0.35,
                    pointRadius: 4,
                    pointBackgroundColor: t.surface,
                    pointBorderColor: t.line,
                    pointBorderWidth: 2
                }]
            },
            options: baseOptions({ plugins: { legend: { display: false } } })
        }));
    }

    function drawPyramid(id, labels, male, female) {
        var context = canvas(id);
        if (!context || !labels.length) {
            return;
        }
        var t = theme();
        register(new Chart(context, {
            type: "bar",
            data: {
                labels: labels,
                datasets: [
                    {
                        label: "Male",
                        data: male.map(function (value) { return -Math.abs(value); }),
                        backgroundColor: t.male,
                        borderRadius: 5
                    },
                    {
                        label: "Female",
                        data: female,
                        backgroundColor: t.female,
                        borderRadius: 5
                    }
                ]
            },
            options: {
                indexAxis: "y",
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: "bottom",
                        labels: { color: t.font, usePointStyle: true, boxWidth: 10, font: { size: 11 } }
                    },
                    tooltip: {
                        backgroundColor: t.tooltip,
                        cornerRadius: 8,
                        callbacks: {
                            label: function (item) {
                                return item.dataset.label + ": " + Math.abs(item.raw);
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        stacked: true,
                        grid: { color: t.grid, drawBorder: false },
                        ticks: {
                            color: t.font,
                            font: { size: 11 },
                            callback: function (value) { return Math.abs(value); }
                        }
                    },
                    y: {
                        stacked: true,
                        grid: { display: false },
                        ticks: { color: t.font, font: { size: 10 } }
                    }
                }
            }
        }));
    }

    function drawMulti(id, labels, datasets) {
        var context = canvas(id);
        if (!context || !labels.length) {
            return;
        }
        var t = theme();
        register(new Chart(context, {
            type: "bar",
            data: {
                labels: labels,
                datasets: datasets.map(function (set, index) {
                    return {
                        label: set.label,
                        data: set.values,
                        backgroundColor: t.palette[index % t.palette.length],
                        borderRadius: 6,
                        maxBarThickness: 26
                    };
                })
            },
            options: baseOptions({})
        }));
    }

    function renderAll(data) {
        if (!data || typeof Chart === "undefined") {
            return;
        }

        if (data.sex) {
            drawDoughnut("sexChart", data.sex.labels, data.sex.values);
        }
        if (data.civil_status) {
            drawDoughnut("civilStatusChart", data.civil_status.labels, data.civil_status.values);
        }
        if (data.employment) {
            drawDoughnut("employmentChart", data.employment.labels, data.employment.values);
        }
        if (data.education) {
            drawBar("educationChart", data.education.labels, data.education.values, "Residents", true);
        }
        if (data.age_groups) {
            drawBar("ageChart", data.age_groups.labels, data.age_groups.values, "Residents", false);
        }
        if (data.pyramid) {
            drawPyramid("pyramidChart", data.pyramid.labels, data.pyramid.male, data.pyramid.female);
        }
        if (data.purok) {
            drawMulti("purokChart", data.purok.labels, [
                { label: "Male", values: data.purok.male },
                { label: "Female", values: data.purok.female }
            ]);
        }
        if (data.trend) {
            drawLine("trendChart", data.trend.labels, data.trend.values, "Registered residents");
        }
        if (data.occupations) {
            drawBar("occupationChart", data.occupations.labels, data.occupations.values, "Residents", true);
        }
        if (data.household_size) {
            drawBar("householdSizeChart", data.household_size.labels, data.household_size.values, "Households", false);
        }
        if (data.income) {
            drawDoughnut("incomeChart", data.income.labels, data.income.values);
        }
        if (data.education_groups) {
            drawBar("educationGroupChart", data.education_groups.labels, data.education_groups.values, "Residents", true);
        }
        if (data.youth) {
            drawDoughnut("youthChart", data.youth.labels, data.youth.values);
        }
        if (data.relationship_types) {
            drawDoughnut("relationshipChart", data.relationship_types.labels, data.relationship_types.values);
        }
    }

    window.rethemeCharts = function () {
        instances.forEach(function (chart) {
            chart.destroy();
        });
        instances = [];
        renderAll(payloadData);
    };

    document.addEventListener("DOMContentLoaded", function () {
        payloadData = payload();
        renderAll(payloadData);
    });
})();
