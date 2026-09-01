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

    function initLinkPicker() {
        var payload = document.getElementById("residentPickerData");
        if (!payload) {
            return;
        }

        var people = [];
        try {
            people = JSON.parse(payload.textContent) || [];
        } catch (error) {
            return;
        }

        var lastNameField = document.getElementById("last_name");
        var middleNameField = document.getElementById("middle_name");
        var birthdateField = document.getElementById("birthdate");
        var sexField = document.getElementById("sex");

        function fieldValue(field) {
            return field && field.value ? field.value.trim().toLowerCase() : "";
        }

        function currentAge() {
            if (!birthdateField || !birthdateField.value) {
                return null;
            }
            var born = new Date(birthdateField.value);
            if (isNaN(born.getTime())) {
                return null;
            }
            var now = new Date();
            var age = now.getFullYear() - born.getFullYear();
            var month = now.getMonth() - born.getMonth();
            if (month < 0 || (month === 0 && now.getDate() < born.getDate())) {
                age--;
            }
            return age;
        }

        function words(text) {
            return text.replace(/[.,;-]/g, " ").split(/\s+/).filter(Boolean);
        }

        function matches(person, terms) {
            var haystack = " " + person.name.toLowerCase();
            return terms.every(function (term) {
                return haystack.indexOf(term.length === 1 ? " " + term : term) !== -1;
            });
        }

        function suggested(role, sex) {
            var age = currentAge();
            var surname = fieldValue(lastNameField);
            var middle = fieldValue(middleNameField);

            return people.filter(function (person) {
                if (sex && person.sex !== sex) {
                    return false;
                }
                if (role === "father") {
                    return surname !== "" && person.last === surname && (age === null || person.age - age >= 12);
                }
                if (role === "mother") {
                    if (middle === "" || (person.middle !== middle && person.last !== middle)) {
                        return false;
                    }
                    return age === null || person.age - age >= 12;
                }
                if (role === "spouse") {
                    var mine = sexField && sexField.value ? sexField.value : "";
                    if (mine && person.sex === mine) {
                        return false;
                    }
                    return age !== null && Math.abs(person.age - age) <= 20;
                }
                return false;
            }).slice(0, 6);
        }

        document.querySelectorAll("[data-rpicker]").forEach(function (picker) {
            var hidden = picker.querySelector("input[type=hidden]");
            var input = picker.querySelector(".rpicker-input");
            var menu = picker.querySelector(".rpicker-menu");
            var clear = picker.querySelector("[data-rpicker-clear]");
            var role = picker.getAttribute("data-rpicker-role");
            var sex = picker.getAttribute("data-rpicker-sex") || "";

            function pool() {
                return sex ? people.filter(function (person) { return person.sex === sex; }) : people;
            }

            function close() {
                menu.hidden = true;
            }

            function choose(person) {
                hidden.value = person.id;
                input.value = person.name;
                picker.classList.add("is-chosen");
                clear.hidden = false;
                close();
            }

            function reset() {
                hidden.value = "";
                input.value = "";
                picker.classList.remove("is-chosen");
                clear.hidden = true;
            }

            function heading(text) {
                var head = document.createElement("div");
                head.className = "rpicker-head";
                head.textContent = text;
                return head;
            }

            function row(person, tone) {
                var item = document.createElement("button");
                item.type = "button";
                item.className = "rpicker-item" + (tone ? " " + tone : "");

                var name = document.createElement("span");
                name.className = "rpicker-name";
                name.textContent = person.name;

                var meta = document.createElement("span");
                meta.className = "rpicker-meta";
                meta.textContent = person.sex.charAt(0) + " | " + person.age + " yrs" +
                    (person.house ? " | " + person.house : "");

                item.appendChild(name);
                item.appendChild(meta);
                item.addEventListener("mousedown", function (event) {
                    event.preventDefault();
                    choose(person);
                });
                return item;
            }

            function render() {
                var terms = words(input.value.trim().toLowerCase());
                menu.innerHTML = "";

                if (terms.length === 0) {
                    var likely = suggested(role, sex);
                    if (likely.length) {
                        menu.appendChild(heading("Suggested from the name entered above"));
                        likely.forEach(function (person) {
                            menu.appendChild(row(person, "is-suggested"));
                        });
                    }
                    menu.appendChild(heading(likely.length ? "All residents" : "Type a name, or pick below"));
                    pool().slice(0, 20).forEach(function (person) {
                        menu.appendChild(row(person, ""));
                    });
                    menu.hidden = false;
                    return;
                }

                var found = pool().filter(function (person) {
                    return matches(person, terms);
                }).slice(0, 25);

                if (found.length === 0) {
                    var empty = document.createElement("div");
                    empty.className = "rpicker-empty";
                    empty.textContent = "No resident matched that name.";
                    menu.appendChild(empty);
                } else {
                    found.forEach(function (person) {
                        menu.appendChild(row(person, ""));
                    });
                }
                menu.hidden = false;
            }

            if (hidden.value) {
                people.forEach(function (person) {
                    if (String(person.id) === String(hidden.value)) {
                        input.value = person.name;
                        picker.classList.add("is-chosen");
                        clear.hidden = false;
                    }
                });
            }

            input.addEventListener("focus", render);
            input.addEventListener("input", function () {
                hidden.value = "";
                picker.classList.remove("is-chosen");
                clear.hidden = input.value === "";
                render();
            });
            input.addEventListener("keydown", function (event) {
                if (event.key === "Escape") {
                    close();
                }
            });
            input.addEventListener("blur", function () {
                window.setTimeout(function () {
                    if (!hidden.value) {
                        input.value = "";
                        clear.hidden = true;
                    }
                    close();
                }, 150);
            });
            clear.addEventListener("click", function () {
                reset();
                input.focus();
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
        initLinkPicker();
        initSigninOverlay();
        initThemeToggle();
    });
})();
