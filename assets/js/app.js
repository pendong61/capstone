(function () {
    "use strict";

    function toggleSidebar() {
        var sidebar = document.getElementById("appSidebar");
        if (!sidebar) {
            return;
        }
        sidebar.classList.toggle("open");
        var existing = document.querySelector(".sidebar-backdrop");
        if (sidebar.classList.contains("open")) {
            var backdrop = document.createElement("div");
            backdrop.className = "sidebar-backdrop";
            backdrop.addEventListener("click", toggleSidebar);
            document.body.appendChild(backdrop);
        } else if (existing) {
            existing.remove();
        }
    }

    function initSidebar() {
        var button = document.getElementById("sidebarToggle");
        if (button) {
            button.addEventListener("click", toggleSidebar);
        }
    }

    function initConfirmations() {
        document.querySelectorAll("[data-confirm]").forEach(function (element) {
            element.addEventListener("click", function (event) {
                if (!window.confirm(element.getAttribute("data-confirm"))) {
                    event.preventDefault();
                }
            });
        });
    }

    function initAutoDismiss() {
        document.querySelectorAll(".alert-auto-dismiss").forEach(function (alert) {
            window.setTimeout(function () {
                alert.style.transition = "opacity 0.4s ease";
                alert.style.opacity = "0";
                window.setTimeout(function () {
                    alert.remove();
                }, 400);
            }, 6000);
        });
    }

    function initAgePreview() {
        var birthdate = document.getElementById("birthdate");
        var preview = document.getElementById("agePreview");
        if (!birthdate || !preview) {
            return;
        }

        function update() {
            if (!birthdate.value) {
                preview.textContent = "";
                return;
            }
            var born = new Date(birthdate.value);
            var today = new Date();
            var age = today.getFullYear() - born.getFullYear();
            var monthDiff = today.getMonth() - born.getMonth();
            if (monthDiff < 0 || (monthDiff === 0 && today.getDate() < born.getDate())) {
                age = age - 1;
            }
            if (age < 0) {
                preview.textContent = "The birthdate cannot be in the future.";
                preview.className = "form-text text-danger";
                return;
            }
            preview.className = "form-text";
            preview.textContent = "Computed age: " + age + " years old.";
            var youth = document.getElementById("youth_classification");
            if (youth && (age < 13 || age > 21)) {
                youth.value = "None";
            }
        }

        birthdate.addEventListener("change", update);
        update();
    }

    function initEmploymentToggle() {
        var employment = document.getElementById("employment_status");
        var school = document.getElementById("school_name");
        if (!employment || !school) {
            return;
        }

        function update() {
            var studying = employment.value === "Studying";
            school.disabled = !studying;
            if (!studying) {
                school.value = "";
            }
        }

        employment.addEventListener("change", update);
        update();
    }

    function initRelationDetailToggle() {
        var relation = document.getElementById("relation_to_head");
        var detail = document.getElementById("relation_other_detail");
        if (!relation || !detail) {
            return;
        }

        function update() {
            var isOther = relation.value === "Other";
            detail.disabled = !isOther;
            detail.required = isOther;
            if (!isOther) {
                detail.value = "";
            }
        }

        relation.addEventListener("change", update);
        update();
    }

    function initDuplicateCheck() {
        var first = document.getElementById("first_name");
        var middle = document.getElementById("middle_name");
        var last = document.getElementById("last_name");
        var birth = document.getElementById("birthdate");
        var target = document.getElementById("duplicateNotice");
        if (!first || !last || !birth || !target) {
            return;
        }

        var endpoint = target.getAttribute("data-endpoint");
        var excludeId = target.getAttribute("data-exclude") || "0";
        var timer = null;

        function request() {
            if (first.value.trim().length < 2 || last.value.trim().length < 2) {
                target.innerHTML = "";
                return;
            }

            var params = new URLSearchParams({
                first_name: first.value.trim(),
                middle_name: middle ? middle.value.trim() : "",
                last_name: last.value.trim(),
                birthdate: birth.value,
                exclude_id: excludeId
            });

            fetch(endpoint + "?" + params.toString(), { headers: { "X-Requested-With": "fetch" } })
                .then(function (response) { return response.json(); })
                .then(function (data) {
                    if (data.exact) {
                        target.innerHTML = '<div class="alert alert-danger mb-0">A resident with the same name and birthdate is already registered. Duplicate records are not allowed.</div>';
                        return;
                    }
                    if (data.similar && data.similar.length > 0) {
                        var rows = data.similar.map(function (person) {
                            return "<li>" + person.name + " &middot; born " + person.birthdate + " &middot; " + (person.household || "no household") + "</li>";
                        }).join("");
                        target.innerHTML = '<div class="alert alert-warning mb-0"><strong>Possible existing record found.</strong><ul class="mb-0 mt-2 small">' + rows + "</ul></div>";
                        return;
                    }
                    target.innerHTML = '<div class="alert alert-success mb-0">No matching resident record was found. This entry is unique.</div>';
                })
                .catch(function () {
                    target.innerHTML = "";
                });
        }

        function schedule() {
            window.clearTimeout(timer);
            timer = window.setTimeout(request, 450);
        }

        [first, last, birth].forEach(function (field) {
            field.addEventListener("input", schedule);
            field.addEventListener("change", schedule);
        });
    }

    function initTableFilter() {
        document.querySelectorAll("[data-table-filter]").forEach(function (input) {
            var table = document.querySelector(input.getAttribute("data-table-filter"));
            if (!table) {
                return;
            }
            input.addEventListener("keyup", function () {
                var keyword = input.value.toLowerCase();
                table.querySelectorAll("tbody tr").forEach(function (row) {
                    row.style.display = row.textContent.toLowerCase().indexOf(keyword) > -1 ? "" : "none";
                });
            });
        });
    }

    function initPrint() {
        document.querySelectorAll("[data-print]").forEach(function (button) {
            button.addEventListener("click", function () {
                window.print();
            });
        });
    }

    function initFormGuard() {
        document.querySelectorAll("form[data-guard]").forEach(function (form) {
            form.addEventListener("submit", function () {
                var submit = form.querySelector("[type=submit]");
                if (submit) {
                    submit.disabled = true;
                    submit.textContent = submit.getAttribute("data-loading") || "Please wait";
                }
            });
        });
    }

    function initThemeToggle() {
        var buttons = document.querySelectorAll("[data-theme-toggle]");
        if (!buttons.length) {
            return;
        }

        function currentTheme() {
            return document.documentElement.getAttribute("data-theme") === "dark" ? "dark" : "light";
        }

        function refreshLabels() {
            var mode = currentTheme();
            buttons.forEach(function (button) {
                button.textContent = mode === "dark" ? "Light mode" : "Dark mode";
                button.setAttribute("title", mode === "dark" ? "Switch to light mode" : "Switch to dark mode");
            });
        }

        refreshLabels();

        buttons.forEach(function (button) {
            button.addEventListener("click", function () {
                var next = currentTheme() === "dark" ? "light" : "dark";
                document.documentElement.setAttribute("data-theme", next);
                try {
                    window.localStorage.setItem("bdps-theme", next);
                } catch (error) {
                    return;
                }
                refreshLabels();
                if (typeof window.rethemeCharts === "function") {
                    window.rethemeCharts();
                }
            });
        });
    }

    function initSigninOverlay() {
        var overlay = document.getElementById("signinOverlay");
        if (!overlay) {
            return;
        }

        function open() {
            overlay.classList.add("open");
            document.body.style.overflow = "hidden";
            var field = document.getElementById("username");
            if (field) {
                window.setTimeout(function () { field.focus(); }, 200);
            }
        }

        function close() {
            overlay.classList.remove("open");
            document.body.style.overflow = "";
        }

        document.querySelectorAll("[data-open-signin]").forEach(function (button) {
            button.addEventListener("click", open);
        });

        document.querySelectorAll("[data-close-signin]").forEach(function (button) {
            button.addEventListener("click", close);
        });

        overlay.addEventListener("click", function (event) {
            if (event.target === overlay) {
                close();
            }
        });

        document.addEventListener("keydown", function (event) {
            if (event.key === "Escape" && overlay.classList.contains("open")) {
                close();
            }
        });

        if (overlay.classList.contains("open")) {
            document.body.style.overflow = "hidden";
        }
    }

    function initResidentPicker() {
        document.querySelectorAll("[data-resident-picker]").forEach(function (select) {
            var search = document.querySelector(select.getAttribute("data-resident-picker"));
            if (!search) {
                return;
            }
            var options = Array.prototype.slice.call(select.options).map(function (option) {
                return { value: option.value, text: option.text };
            });
            search.addEventListener("keyup", function () {
                var keyword = search.value.toLowerCase();
                var current = select.value;
                select.innerHTML = "";
                options.forEach(function (option) {
                    if (option.text.toLowerCase().indexOf(keyword) > -1 || option.value === "") {
                        var element = document.createElement("option");
                        element.value = option.value;
                        element.text = option.text;
                        select.appendChild(element);
                    }
                });
                select.value = current;
            });
        });
    }

    document.addEventListener("DOMContentLoaded", function () {
        initSidebar();
        initConfirmations();
        initAutoDismiss();
        initAgePreview();
        initEmploymentToggle();
        initRelationDetailToggle();
        initDuplicateCheck();
        initTableFilter();
        initPrint();
        initFormGuard();
        initResidentPicker();
        initSigninOverlay();
        initThemeToggle();
    });
})();
