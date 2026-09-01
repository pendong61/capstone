(function (global) {
    "use strict";

    var NODE_WIDTH = 200;
    var NODE_HEIGHT = 90;
    var SPOUSE_GAP = 20;
    var SIBLING_GAP = 28;
    var LEVEL_HEIGHT = 168;
    var SVG_NS = "http://www.w3.org/2000/svg";
    var defsLayer = null;
    var clipCounter = 0;

    function createElement(name, attributes) {
        var element = document.createElementNS(SVG_NS, name);
        Object.keys(attributes || {}).forEach(function (key) {
            element.setAttribute(key, attributes[key]);
        });
        return element;
    }

    function unitWidth(node) {
        var spouseCount = (node.spouses || []).length;
        return NODE_WIDTH + spouseCount * (NODE_WIDTH + SPOUSE_GAP);
    }

    function unitCentre(node) {
        return node.left + unitWidth(node) / 2;
    }

    function layout(node, depth, cursor) {
        node.depth = depth;
        node.y = depth * LEVEL_HEIGHT;

        var width = unitWidth(node);
        var children = node.children || [];

        if (children.length === 0) {
            node.left = cursor.value;
            node.x = cursor.value + NODE_WIDTH / 2;
            cursor.value += width + SIBLING_GAP;
            return;
        }

        var branchStart = cursor.value;

        children.forEach(function (child) {
            layout(child, depth + 1, cursor);
        });

        var first = children[0];
        var last = children[children.length - 1];
        var centre = (unitCentre(first) + unitCentre(last)) / 2;
        var desiredLeft = centre - width / 2;

        if (desiredLeft < branchStart) {
            desiredLeft = branchStart;
        }

        node.left = desiredLeft;
        node.x = desiredLeft + NODE_WIDTH / 2;
        cursor.value = Math.max(cursor.value, desiredLeft + width + SIBLING_GAP);
    }

    function flatten(node, collection) {
        collection.push(node);
        (node.children || []).forEach(function (child) {
            flatten(child, collection);
        });
        return collection;
    }

    function anchorPoint(node) {
        if ((node.spouses || []).length === 0) {
            return node.x;
        }
        return unitCentre(node);
    }

    function buildCard(person, x, y, options, extraClass) {
        var isFocus = options.focusId && Number(options.focusId) === Number(person.id);
        var classes = "tree-node-card " + (extraClass || "") + (isFocus ? " focus-card" : "");

        var group = createElement("g", {
            "class": classes,
            "transform": "translate(" + x + "," + y + ")"
        });

        var accent = person.sex === "Male" ? "#1d4ed8" : "#b23a5f";
        if (person.status !== "Active") {
            accent = "#8a97a8";
        }

        group.appendChild(createElement("rect", {
            "class": "node-body",
            x: 0,
            y: 0,
            width: NODE_WIDTH,
            height: NODE_HEIGHT,
            rx: 12,
            ry: 12
        }));

        group.appendChild(createElement("rect", {
            x: 0,
            y: 0,
            width: 5,
            height: NODE_HEIGHT,
            rx: 3,
            ry: 3,
            fill: accent
        }));

        var avatarX = 32;
        var avatarY = 34;
        var avatarR = 19;

        if (person.photo && defsLayer) {
            clipCounter = clipCounter + 1;
            var clipId = "treePhotoClip" + clipCounter;
            var clip = createElement("clipPath", { id: clipId });
            clip.appendChild(createElement("circle", { cx: avatarX, cy: avatarY, r: avatarR }));
            defsLayer.appendChild(clip);

            var image = createElement("image", {
                x: avatarX - avatarR,
                y: avatarY - avatarR,
                width: avatarR * 2,
                height: avatarR * 2,
                preserveAspectRatio: "xMidYMid slice",
                "clip-path": "url(#" + clipId + ")"
            });
            image.setAttributeNS("http://www.w3.org/1999/xlink", "href", person.photo);
            image.setAttribute("href", person.photo);
            group.appendChild(image);

            group.appendChild(createElement("circle", {
                cx: avatarX,
                cy: avatarY,
                r: avatarR,
                fill: "none",
                stroke: accent,
                "stroke-width": 2
            }));
        } else {
            group.appendChild(createElement("circle", {
                cx: avatarX,
                cy: avatarY,
                r: avatarR,
                fill: person.sex === "Male" ? "rgba(29,78,216,0.12)" : "rgba(178,58,95,0.12)"
            }));

            var initials = createElement("text", {
                x: avatarX,
                y: avatarY + 4,
                "text-anchor": "middle",
                "font-size": 12,
                "font-weight": 700,
                fill: accent
            });
            initials.textContent = person.initials;
            group.appendChild(initials);
        }

        var name = createElement("text", { "class": "node-name", x: 60, y: 26 });
        name.textContent = truncate(person.short_name || person.name, 18);
        group.appendChild(name);

        var meta = createElement("text", { "class": "node-meta", x: 60, y: 41 });
        meta.textContent = person.sex.charAt(0) + " | " + person.age + " yrs";
        group.appendChild(meta);

        var extra = createElement("text", { "class": "node-meta", x: 60, y: 54 });
        extra.textContent = person.household ? person.household : "Unassigned";
        group.appendChild(extra);

        if (person.relation) {
            group.appendChild(createElement("rect", {
                "class": "node-badge",
                x: 8,
                y: 64,
                width: NODE_WIDTH - 16,
                height: 19,
                rx: 9,
                ry: 9
            }));

            var relation = createElement("text", {
                "class": "node-relation",
                x: NODE_WIDTH / 2,
                y: 77,
                "text-anchor": "middle"
            });
            relation.textContent = truncate(person.relation, 26);
            group.appendChild(relation);
        }

        var title = createElement("title", {});
        title.textContent = person.name + " | " + person.sex + " | " + person.age + " years old"
            + (person.relation ? " | " + person.relation : "")
            + " | " + (person.purok || "No purok");
        group.appendChild(title);

        if (options.profileUrl) {
            group.addEventListener("click", function () {
                window.location.href = options.profileUrl + person.id;
            });
        }

        return group;
    }

    function truncate(value, limit) {
        if (!value) {
            return "";
        }
        return value.length > limit ? value.substring(0, limit - 1) + "." : value;
    }

    function connector(fromX, fromY, toX, toY) {
        var midY = fromY + (toY - fromY) / 2;
        return "M " + fromX + " " + fromY +
            " L " + fromX + " " + (midY - 8) +
            " Q " + fromX + " " + midY + " " + (fromX + (toX > fromX ? 8 : -8)) + " " + midY +
            " L " + (toX - (toX > fromX ? 8 : -8)) + " " + midY +
            " Q " + toX + " " + midY + " " + toX + " " + (midY + 8) +
            " L " + toX + " " + toY;
    }

    function render(containerId, treeData, options) {
        var container = document.getElementById(containerId);
        if (!container || !treeData) {
            return;
        }

        options = options || {};
        var invert = options.mode === "ancestors";

        if (invert) {
            normaliseAncestors(treeData);
        }

        var cursor = { value: 0 };
        layout(treeData, 0, cursor);

        var nodes = flatten(treeData, []);
        var minX = Infinity;
        var maxX = -Infinity;
        var minY = Infinity;
        var maxY = -Infinity;

        nodes.forEach(function (node) {
            if (invert) {
                node.y = -node.y;
            }
            minX = Math.min(minX, node.left);
            maxX = Math.max(maxX, node.left + unitWidth(node));
            minY = Math.min(minY, node.y);
            maxY = Math.max(maxY, node.y + NODE_HEIGHT);
        });

        var padding = 60;
        var width = (maxX - minX) + padding * 2;
        var height = (maxY - minY) + padding * 2;

        container.innerHTML = "";

        function stageSize() {
            return {
                width: Math.max(container.clientWidth || 0, 320),
                height: Math.max(container.clientHeight || 0, 420)
            };
        }

        var stage = stageSize();
        var svg = createElement("svg", {
            id: "familyTreeCanvas",
            xmlns: SVG_NS,
            width: "100%",
            height: "100%",
            preserveAspectRatio: "xMidYMid meet",
            viewBox: "0 0 " + stage.width + " " + stage.height
        });

        defsLayer = createElement("defs", {});
        svg.appendChild(defsLayer);

        var viewport = createElement("g", { id: "familyTreeViewport" });
        svg.appendChild(viewport);

        var offsetX = padding - minX;
        var offsetY = padding - minY;

        var linkLayer = createElement("g", {});
        var nodeLayer = createElement("g", {});
        viewport.appendChild(linkLayer);
        viewport.appendChild(nodeLayer);

        nodes.forEach(function (node) {
            var baseX = node.left + offsetX;
            var baseY = node.y + offsetY;

            (node.spouses || []).forEach(function (spouse, index) {
                var spouseX = baseX + (index + 1) * (NODE_WIDTH + SPOUSE_GAP);
                var lineY = baseY + NODE_HEIGHT / 2;
                linkLayer.appendChild(createElement("path", {
                    "class": "tree-link spouse-link spouse-link-" + Math.min(index + 1, 4),
                    d: "M " + (spouseX - SPOUSE_GAP) + " " + lineY + " L " + spouseX + " " + lineY
                }));
                nodeLayer.appendChild(buildCard(spouse, spouseX, baseY, options, "spouse-card"));
            });

            nodeLayer.appendChild(buildCard(node, baseX, baseY, options, "primary-card"));

            (node.children || []).forEach(function (child) {
                var startX = anchorPoint(node) + offsetX;
                var startY = invert ? baseY : baseY + NODE_HEIGHT;
                var endX = child.x + offsetX;
                var endY = invert ? child.y + offsetY + NODE_HEIGHT : child.y + offsetY;
                linkLayer.appendChild(createElement("path", {
                    "class": "tree-link" + (child.step ? " step-link" : ""),
                    d: connector(startX, startY, endX, endY)
                }));
            });
        });

        container.appendChild(svg);
        enableInteractions(svg, viewport, viewport);
    }

    function normaliseAncestors(node) {
        node.children = node.parents || [];
        (node.children || []).forEach(normaliseAncestors);
    }

    function enableInteractions(svg, viewport, content) {
        var MIN_SCALE = 0.04;
        var MAX_SCALE = 3;

        var scale = 1;
        var translateX = 0;
        var translateY = 0;
        var dragging = false;
        var startX = 0;
        var startY = 0;

        function apply() {
            viewport.setAttribute("transform",
                "translate(" + translateX + "," + translateY + ") scale(" + scale + ")");
        }

        function clampScale(value) {
            return Math.min(MAX_SCALE, Math.max(MIN_SCALE, value));
        }

        function svgPoint(event) {
            var box = svg.getBoundingClientRect();
            var view = svg.viewBox.baseVal;
            if (!view || !view.width || !box.width) {
                return { x: 0, y: 0 };
            }
            return {
                x: (event.clientX - box.left) * (view.width / box.width),
                y: (event.clientY - box.top) * (view.height / box.height)
            };
        }

        function zoomAt(point, factor) {
            var next = clampScale(scale * factor);
            if (next === scale) {
                return;
            }
            translateX = point.x - (point.x - translateX) * (next / scale);
            translateY = point.y - (point.y - translateY) * (next / scale);
            scale = next;
            apply();
        }

        function zoomCentre(factor) {
            var view = svg.viewBox.baseVal;
            zoomAt({ x: view.width / 2, y: view.height / 2 }, factor);
        }

        function fit() {
            var view = svg.viewBox.baseVal;
            var box = content.getBBox();
            if (!box.width || !box.height) {
                return;
            }
            scale = clampScale(Math.min(view.width / box.width, view.height / box.height) * 0.92);
            translateX = (view.width - box.width * scale) / 2 - box.x * scale;
            translateY = (view.height - box.height * scale) / 2 - box.y * scale;
            apply();
        }

        svg.addEventListener("mousedown", function (event) {
            if (event.button !== 0) {
                return;
            }
            dragging = true;
            svg.classList.add("dragging");
            startX = event.clientX - translateX;
            startY = event.clientY - translateY;
        });

        window.addEventListener("mousemove", function (event) {
            if (!dragging) {
                return;
            }
            translateX = event.clientX - startX;
            translateY = event.clientY - startY;
            apply();
        });

        window.addEventListener("mouseup", function () {
            dragging = false;
            svg.classList.remove("dragging");
        });

        svg.addEventListener("wheel", function (event) {
            event.preventDefault();

            if (event.ctrlKey || event.metaKey) {
                zoomAt(svgPoint(event), Math.exp(-event.deltaY * 0.0035));
                return;
            }

            translateX -= event.deltaX;
            translateY -= event.deltaY;
            apply();
        }, { passive: false });

        svg.setAttribute("tabindex", "0");

        var area = svg.closest(".tree-canvas-wrapper") || svg.parentNode;
        var pointerInside = false;

        area.addEventListener("mouseenter", function () { pointerInside = true; });
        area.addEventListener("mouseleave", function () { pointerInside = false; });

        function typingSomewhere(target) {
            if (!target || !target.tagName) {
                return false;
            }
            var tag = target.tagName.toLowerCase();
            return tag === "input" || tag === "textarea" || tag === "select" || target.isContentEditable;
        }

        document.addEventListener("keydown", function (event) {
            if (typingSomewhere(event.target)) {
                return;
            }
            if (!pointerInside && !area.contains(document.activeElement)) {
                return;
            }

            var step = event.shiftKey ? 160 : 60;
            if (event.key === "ArrowLeft") { translateX += step; }
            else if (event.key === "ArrowRight") { translateX -= step; }
            else if (event.key === "ArrowUp") { translateY += step; }
            else if (event.key === "ArrowDown") { translateY -= step; }
            else if (event.key === "+" || event.key === "=") { event.preventDefault(); zoomCentre(1.15); return; }
            else if (event.key === "-" || event.key === "_") { event.preventDefault(); zoomCentre(0.87); return; }
            else if (event.key === "0") { event.preventDefault(); fit(); return; }
            else { return; }
            event.preventDefault();
            apply();
        });

        function bind(id, handler) {
            var button = document.getElementById(id);
            if (button) {
                button.addEventListener("click", handler);
            }
        }

        bind("treeZoomIn", function () { zoomCentre(1.15); });
        bind("treeZoomOut", function () { zoomCentre(0.87); });
        bind("treeFit", fit);
        bind("treeReset", function () {
            scale = 1;
            translateX = 0;
            translateY = 0;
            apply();
        });
        bind("treePanLeft", function () { translateX += 140; apply(); });
        bind("treePanRight", function () { translateX -= 140; apply(); });
        bind("treePanUp", function () { translateY += 140; apply(); });
        bind("treePanDown", function () { translateY -= 140; apply(); });

        function openingView() {
            var view = svg.viewBox.baseVal;
            var box = content.getBBox();
            if (!box.width || !box.height) {
                return;
            }

            if (box.width <= view.width && box.height <= view.height) {
                fit();
                return;
            }

            var focus = content.querySelector(".focus-card");
            if (!focus) {
                fit();
                return;
            }

            var spot = focus.getBBox();
            var placed = focus.transform.baseVal.consolidate();
            var spotX = placed ? placed.matrix.e : 0;
            var spotY = placed ? placed.matrix.f : 0;

            scale = 1;
            translateX = view.width / 2 - (spotX + spot.width / 2);
            translateY = view.height / 3 - (spotY + spot.height / 2);
            apply();
        }

        window.setTimeout(openingView, 40);

        var resizeTimer = null;
        window.addEventListener("resize", function () {
            window.clearTimeout(resizeTimer);
            resizeTimer = window.setTimeout(function () {
                var host = svg.parentNode;
                if (!host) {
                    return;
                }
                var w = Math.max(host.clientWidth || 0, 320);
                var h = Math.max(host.clientHeight || 0, 420);
                svg.setAttribute("viewBox", "0 0 " + w + " " + h);
                fit();
            }, 150);
        });
    }

    global.FamilyTree = { render: render };
})(window);
