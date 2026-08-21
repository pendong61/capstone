(function () {
    "use strict";

    var PALETTE = ["#0fb9a4", "#6474f0", "#f0a338", "#ef5f7d", "#3fb4e0", "#9b6cf0", "#5ec98a", "#e07b2e", "#8a97a8", "#c53a5c"];
    var GRID_COLOR = "rgba(108, 124, 146, 0.14)";
    var FONT_COLOR = "#6c7c92";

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

    function baseOptions(extra) {
        var options = {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    labels: {
                        color: FONT_COLOR,
                        boxWidth: 12,
                        boxHeight: 12,
                        usePointStyle: true,
                        font: { size: 11, family: "Segoe UI" }
                    }
                },
                tooltip: {
                    backgroundColor: "#0b1e30",
                    padding: 10,
                    titleFont: { size: 12 },
                    bodyFont: { size: 12 },
                    cornerRadius: 8
                }
            },
            scales: {
                x: {
                    grid: { color: GRID_COLOR, drawBorder: false },
                    ticks: { color: FONT_COLOR, font: { size: 11 } }
                },
                y: {
                    grid: { color: GRID_COLOR, drawBorder: false },
                    ticks: { color: FONT_COLOR, font: { size: 11 }, precision: 0 },
                    beginAtZero: true
                }
            }
        };
        return Object.assign(options, extra || {});
    }

    function circularOptions() {
        return {
            responsive: true,
            maintainAspectRatio: false,
            cutout: "58%",
            plugins: {
                legend: {
                    position: "bottom",
                    labels: {
                        color: FONT_COLOR,
                        boxWidth: 10,
                        boxHeight: 10,
                        usePointStyle: true,
                        padding: 14,
                        font: { size: 11 }
                    }
                },
                tooltip: {
                    backgroundColor: "#0b1e30",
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
        new Chart(context, {
            type: "doughnut",
            data: {
                labels: labels,
                datasets: [{
                    data: values,
                    backgroundColor: PALETTE,
                    borderWidth: 3,
                    borderColor: "#ffffff"
                }]
            },
            options: circularOptions()
        });
    }

    function drawBar(id, labels, values, label, horizontal) {
        var context = canvas(id);
        if (!context || !labels.length) {
            return;
        }
        new Chart(context, {
            type: "bar",
            data: {
                labels: labels,
                datasets: [{
                    label: label,
                    data: values,
                    backgroundColor: "rgba(15, 185, 164, 0.75)",
                    hoverBackgroundColor: "#0a8f7f",
                    borderRadius: 6,
                    maxBarThickness: 34
                }]
            },
            options: baseOptions({
                indexAxis: horizontal ? "y" : "x",
                plugins: { legend: { display: false } }
            })
        });
    }

    function drawLine(id, labels, values, label) {
        var context = canvas(id);
        if (!context || !labels.length) {
            return;
        }
        new Chart(context, {
            type: "line",
            data: {
                labels: labels,
                datasets: [{
                    label: label,
                    data: values,
                    borderColor: "#6474f0",
                    backgroundColor: "rgba(100, 116, 240, 0.14)",
                    fill: true,
                    tension: 0.35,
                    pointRadius: 4,
                    pointBackgroundColor: "#ffffff",
                    pointBorderColor: "#6474f0",
                    pointBorderWidth: 2
                }]
            },
            options: baseOptions({ plugins: { legend: { display: false } } })
        });
    }

    function drawPyramid(id, labels, male, female) {
        var context = canvas(id);
        if (!context || !labels.length) {
            return;
        }
        new Chart(context, {
            type: "bar",
            data: {
                labels: labels,
                datasets: [
                    {
                        label: "Male",
                        data: male.map(function (value) { return -Math.abs(value); }),
                        backgroundColor: "rgba(15, 185, 164, 0.8)",
                        borderRadius: 5
                    },
                    {
                        label: "Female",
                        data: female,
                        backgroundColor: "rgba(239, 95, 125, 0.8)",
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
                        labels: { color: FONT_COLOR, usePointStyle: true, boxWidth: 10, font: { size: 11 } }
                    },
                    tooltip: {
                        backgroundColor: "#0b1e30",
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
                        grid: { color: GRID_COLOR, drawBorder: false },
                        ticks: {
                            color: FONT_COLOR,
                            font: { size: 11 },
                            callback: function (value) { return Math.abs(value); }
                        }
                    },
                    y: {
                        stacked: true,
                        grid: { display: false },
                        ticks: { color: FONT_COLOR, font: { size: 10 } }
                    }
                }
            }
        });
    }

    function drawMulti(id, labels, datasets) {
        var context = canvas(id);
        if (!context || !labels.length) {
            return;
        }
        new Chart(context, {
            type: "bar",
            data: {
                labels: labels,
                datasets: datasets.map(function (set, index) {
                    return {
                        label: set.label,
                        data: set.values,
                        backgroundColor: PALETTE[index % PALETTE.length],
                        borderRadius: 6,
                        maxBarThickness: 28
                    };
                })
            },
            options: baseOptions({})
        });
    }

    document.addEventListener("DOMContentLoaded", function () {
        var data = payload();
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
    });
})();
