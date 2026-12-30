// While a run is going, ask Kanboard for its answer and show it once it is written.
(function () {
    "use strict";

    var WAIT_MS = 5000;

    function watch(element) {
        function next() {
            window.setTimeout(ask, document.hidden ? WAIT_MS * 6 : WAIT_MS);
        }

        function ask() {
            fetch(element.dataset.url, { credentials: "same-origin", headers: { Accept: "application/json" } })
                .then(function (response) {
                    if (response.status === 401 || response.status === 403) {
                        return null;
                    }
                    if (!response.ok) {
                        throw new Error("status " + response.status);
                    }
                    return response.json();
                })
                .then(function (answer) {
                    if (answer === null) {
                        return;
                    }
                    if (answer.written === 0 && answer.running > 0) {
                        next();
                        return;
                    }
                    show();
                })
                .catch(next);
        }

        // Never reload over a comment somebody is writing or an open dialog.
        function show() {
            var writing = Array.prototype.some.call(document.querySelectorAll("textarea"), function (field) {
                return field.value !== field.defaultValue;
            });
            if (writing || document.getElementById("modal-box")) {
                window.setTimeout(show, WAIT_MS);
                return;
            }
            window.location.reload();
        }

        next();
    }

    document.addEventListener("DOMContentLoaded", function () {
        document.querySelectorAll(".js-automatio-running").forEach(watch);
    });
})();
