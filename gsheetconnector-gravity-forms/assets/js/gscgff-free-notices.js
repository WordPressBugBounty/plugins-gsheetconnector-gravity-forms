document.addEventListener("DOMContentLoaded", function () {
  document.querySelectorAll(".gscgff-activate-banner").forEach(function (box) {
    box.querySelectorAll("[data-do]").forEach(function (btn) {
      btn.addEventListener("click", function () {
        var data = new FormData();
        data.append("action", "gscgff_free_global_notice_action");
        data.append("nonce", gscgffFreeGlobal.nonce);
        data.append("do", btn.getAttribute("data-do"));
        data.append("notice", btn.getAttribute("data-notice") || "auth");

        fetch(gscgffFreeGlobal.ajax_url, {
          method: "POST",
          body: data,
          credentials: "same-origin",
        });

        box.style.display = "none";
      });
    });
  });
});
