jQuery(document).ready(function () {
  var sheetId = jQuery("#gf-gs-sheet-id").val();
  var tabId = jQuery("#gf-gs-tab-id").val();

  if (sheetId != "" && tabId != "") {
    jQuery("#sheet_url").html(
      '<a class="gr_sheet_url sheet_url common-sheet-url btn-sheet mr-10 text-dark text-decoration-none mt-20 blinking-button" href="https://docs.google.com/spreadsheets/d/' +
        sheetId +
        "/edit#gid=" +
        tabId +
        '" target="_blank">View Spreadsheet</a><a class="gf-sheet-reset-button btn btn-reset">Reset</a>',
    );
    // jQuery("#sheet_iframe").html('<iframe src="https://docs.google.com/spreadsheets/d/'+sheetId+'/edit#gid='+tabId+'" style="position:absolute; width:100%; height:100%; border:none;  padding:0; overflow:hidden; z-index:999999;border: 2px solid #000000; margin-left: -22px; margin-top: 20%;" />');
  } else {
    if (sheetId != "") {
      var tabId = jQuery("#gf-gs-tab-id").val(0);
      var tabId = 0;
      jQuery("#sheet_url").html(
        '<a class="gr_sheet_url sheet_url common-sheet-url btn-sheet mr-10 text-dark text-decoration-none mt-20 blinking-button" href="https://docs.google.com/spreadsheets/d/' +
          sheetId +
          "/edit#gid=" +
          tabId +
          '" target="_blank">View Spreadsheet</a><a class="gf-sheet-reset-button btn btn-reset">Reset</a>',
      );
    }
  }
  jQuery("#gr_pre_sheet").on("click", function () {
    console.log("here scroll");
    jQuery([document.documentElement, document.body]).animate(
      {
        scrollTop: jQuery("#sheet_iframe").offset().top,
      },
      1000,
    );
  });
  /**
   * verify the api code
   * @since 1.0
   */
  jQuery(document).on("click", "#save-code", function () {
    jQuery(".loading-sign").addClass("loading");
    var data = {
      action: "verify_code_integation",
      code: jQuery("#gfgs-code").val(),
      security: jQuery("#gf-ajax-nonce").val(),
    };
    jQuery.post(ajaxurl, data, function (response) {
      if (response == -1) {
        return false; // Invalid nonce
      }

      if (!response.success) {
        jQuery(".loading-sign").removeClass("loading");
        jQuery("#gsc-validation-message").empty();
        jQuery(
          "<span class='gsc-msg gsc-error fw-400 text-dark text-center pt-10 pb-10 manual-margin'>Access code Can't be blank.</span>",
        ).appendTo("#gsc-validation-message");
      } else {
        jQuery(".loading-sign").removeClass("loading");
        jQuery("#gsc-validation-message").empty();
        jQuery(
          "<div class='gsc-msg gsc-success fw-400 text-dark text-center pt-10 pb-10 manual-margin'>Your Google Access Code is Authorized and Saved.</div>",
        ).appendTo("#gsc-validation-message");

        setTimeout(function () {
          window.location.href = jQuery("#redirect_auth_gravityforms").val();
        }, 1000);
      }
    });
  });
  /**
   * deactivate the api code
   * @since 1.0
   */

  // Open popup instead of alert
  jQuery(document).on("click", "#deactivate-log", function () {
    jQuery("#gscgff-confirm-deactive-popup-free").removeClass("d-none");
  });

  // Cancel button
  jQuery(document).on(
    "click",
    "#gscgff-deactive-popup-free-cancel",
    function () {
      jQuery("#gscgff-confirm-deactive-popup-free").addClass("d-none");
    },
  );

  // Click outside popup to close
  jQuery(document).on(
    "click",
    "#gscgff-confirm-deactive-popup-free",
    function (e) {
      if (jQuery(e.target).is(this)) {
        jQuery(this).addClass("d-none");
      }
    },
  );

  // Confirm Deactivate
  jQuery(document).on(
    "click",
    "#gscgff-deactive-popup-free-confirm",
    function () {
      jQuery("#gscgff-confirm-deactive-popup-free").addClass("d-none");
      jQuery(".loading-sign-deactive").addClass("loading");

      var data = {
        action: "deactivate_gs_code_integation",
        security: jQuery("#gf-ajax-nonce").val(),
      };

      jQuery.post(ajaxurl, data, function (response) {
        jQuery(".loading-sign-deactive").removeClass("loading");
        jQuery("#gsc-validation-deactivate-message").empty();

        if (response === -1) {
          return false; // Invalid nonce
        }

        if (!response.success) {
          return;
        }

        jQuery(
          "<div class='gsc-msg gsc-success fw-400 text-dark text-center pt-10 pb-10 manual-margin'>Your account is removed. Reauthenticate again to integrate Gravity Forms with Google Sheet.</div>",
        ).appendTo("#gsc-validation-deactivate-message");

        setTimeout(function () {
          location.reload();
        }, 1000);
      });
    },
  );

  /**
   * Clear debug
   */
  jQuery(document).on("click", ".clear-debug", function () {
    jQuery(".clear-loading-sign").addClass("loading");
    var data = {
      action: "gfgs_clear_log",
      security: jQuery("#gf-ajax-nonce").val(),
    };
    jQuery.post(ajaxurl, data, function (response) {
      if (response == -1) {
        return false; // Invalid nonce
      }
      var clear_msg = response.data;
      if (response.success) {
        jQuery(".clear-loading-sign").removeClass("loading");
        jQuery("#gsheet-validation-message").empty();
        jQuery(
          "<span class='gs-valid-message'>" + clear_msg + "</span>",
        ).appendTo("#gsheet-validation-message");
        setTimeout(function () {
          location.reload();
        }, 1000);
      }
    });
  });
  /**
   * Clear debug for system status tab
   */
  jQuery(document).on("click", ".clear-content-logs-gf", function () {
    jQuery(".loading-sign").addClass("loading");
    var data = {
      action: "gf_clear_debug_log",
      security: jQuery("#gf-ajax-nonce").val(),
    };
    jQuery.post(ajaxurl, data, function (response) {
      if (response == -1) {
        return false; // Invalid nonce
      }

      if (response.success) {
        jQuery(".loading-sign").removeClass("loading");
        jQuery("#gsc-validation-message").empty();
        jQuery(
          "<span class='gsc-msg gsc-error fw-400 text-dark text-center pt-10 pb-10 manual-margin'>Access code Can't be blank.</span>",
        ).appendTo("#gsc-validation-message");
      } else {
        jQuery(".loading-sign").removeClass("loading");
        jQuery("#gsc-validation-message").empty();
        jQuery(
          "<div class='gsc-msg gsc-success fw-400 text-dark text-center pt-10 pb-10 manual-margin'>Your Google Access Code is Authorized and Saved.</div>",
        ).appendTo("#gsc-validation-message");
        setTimeout(function () {
          window.location.href = jQuery("#redirect_auth_gravityform").val();
        }, 1000);
      }
    });
  });

  /**
   * Sync with google account to fetch latest sheet and tab name list.
   */
  jQuery(document).on("click", "#gfgs-sync", function () {
    jQuery(this).parent().children(".loading-sign").addClass("loading");
    var integration = jQuery(this).data("init");
    var data = {
      action: "sync_with_google_account",
      isajax: "yes",
      isinit: integration,
      security: jQuery("#gf-ajax-nonce").val(),
    };

    jQuery.post(ajaxurl, data, function (response) {
      if (response == -1) {
        return false; // Invalid nonce
      }

      if (response.data.success === "yes") {
        jQuery(".loading-sign").removeClass("loading");
        jQuery("#gsheet-validation-message").empty();
        jQuery(
          "<span class='gsheet-valid-message'>Fetched all sheet details.</span>",
        ).appendTo("#gsheet-validation-message");
      } else {
        jQuery(this).parent().children(".loading-sign").removeClass("loading");
        location.reload(); // simply reload the page
      }
    });
  });
  /**
   * Get tab name list
   */
  jQuery(document).on("change", "#sheetname", function () {
    var sheetnames = jQuery(this).val();
    var nonce = jQuery("#gf-ajax-nonce").val();

    jQuery(".loading-sign").addClass("loading");
    var data = {
      action: "get_tabname_list",
      sheetname: sheetnames,
      security: nonce,
    };

    jQuery.post(ajaxurl, data, function (response) {
      jQuery(".loading-sign").removeClass("loading");
      if (response == -1) {
        return false; // Invalid nonce
      }
      if (response.success) {
        jQuery("#tabname").html(html_decode(response.data));
        jQuery(".loading-sign").removeClass("loading");
      }
    });
  });

  // TODO : Combine into one
  jQuery(document).on("change", "#tabname", function () {
    var sheetname = jQuery("#sheetname").val();
    var tabname = jQuery(this).val();
    var nonce = jQuery("#gf-ajax-nonce").val();
    jQuery(".loading-sign").addClass("loading");
    var data = {
      action: "get_sheet_id_name",
      sheetname: sheetname,
      tabname: tabname,
      security: nonce,
    };
    jQuery.post(ajaxurl, data, function (response) {
      if (response == -1) {
        return false; // Invalid nonce
      }

      if (response.success) {
        jQuery("#gaddon-setting-row-sheeturl>td").html(
          html_decode(response.data),
        );
      }
      jQuery(".loading-sign").removeClass("loading");
    });
  });

  function html_decode(input) {
    var doc = new DOMParser().parseFromString(input, "text/html");
    return doc.documentElement.textContent;
  }

  jQuery(".update-renewal").click(function () {
    var data = {
      action: "update_license_expiration",
      security: jQuery("#gsgf_ajax_nonce").val(),
    };

    jQuery.post(ajaxurl, data, function (response) {
      if (response.success) {
        jQuery(".gsgf-renew").slideUp("slow");
      }
    });
  });

  jQuery(".hide-renew-box").click(function () {
    var data = {
      action: "hide_renew_box",
      security: jQuery("#gsgf_ajax_nonce").val(),
    };

    jQuery.post(ajaxurl, data, function (response) {
      if (response.success) {
        jQuery(".gsgf-renew").slideUp("slow");
      }
    });
  });

  jQuery("#gform-settings").submit(function (e) {
    var sheetName = jQuery("#gf-gs-sheet-name").val();
    var sheetId = jQuery("#gf-gs-sheet-id").val();
    var tabName = jQuery("#gf-gs-sheet-tab-name").val();
    var tabId = jQuery("#gf-gs-tab-id").val();

    jQuery("#error-sheetName").html("");
    jQuery("#error-sheetId").html("");
    jQuery("#error-tabName").html("");
    jQuery("#error-tabId").html("");

    if (sheetName == "") {
      e.preventDefault();
      jQuery("#error-sheetName").html("This field is required.");
    }

    if (sheetId == "") {
      e.preventDefault();
      jQuery("#error-sheetId").html("This field is required.");
    }

    if (tabName == "") {
      e.preventDefault();
      jQuery("#error-tabName").html("This field is required.");
    }

    if (tabId == "") {
      e.preventDefault();
      jQuery("#error-tabId").html("This field is required.");
    }
  });

  if (
    jQuery(".gform-settings-field__display_note :first-child").hasClass(
      "gs-display-note",
    )
  ) {
    jQuery("#gform-settings-save").css("display", "none");
  }
});

// Msg Hide ///

jQuery(document).ready(function ($) {
  // Check if the message has already been hidden by looking in localStorage
  if (localStorage.getItem("googleDriveMsgHidden") === "true") {
    jQuery("#google-drive-msg").hide(); // Hide the message if it's already hidden
  }

  // On button click, hide the #google-drive-msg div and store the hidden state in localStorage
  jQuery(".button_gravityformgsc").on("click", function () {
    jQuery("#google-drive-msg").hide(); // Hide the message
    localStorage.setItem("googleDriveMsgHidden", "true"); // Save the hidden state in localStorage
  });

  // On #deactivate-log click, show the #google-drive-msg div and clear localStorage
  jQuery("#deactivate-log").on("click", function () {
    // jQuery('#google-drive-msg').show(); // Show the message
    localStorage.removeItem("googleDriveMsgHidden"); // Remove the hidden state from localStorage
  });
});
jQuery(document).ready(function ($) {
  jQuery(".gf-install-plugin-btn").on("click", function () {
    var button = jQuery(this);
    var pluginSlug = button.data("plugin");
    var downloadUrl = button.data("download");
    var loaderSpan = button
      .closest(".button-bar")
      .find(".loading-sign-install");
    loaderSpan.addClass("loading");
    jQuery.ajax({
      url: ajaxurl,
      type: "POST",
      data: {
        action: "gs_gravity_install_plugin",
        plugin_slug: pluginSlug,
        download_url: downloadUrl,
        security: jQuery("#gs_gravity_ajax_nonce").val(),
      },
      success: function (response) {
        loaderSpan.removeClass("loading");
        if (response.success) {
          button.hide();
          button.closest(".button-bar").find(".gf-activate-plugin-btn").show();
        } else {
          button.html("Install").prop("disabled", false);
        }
      },
      error: function () {
        loaderSpan.removeClass("loading");
        button.html("Install").prop("disabled", false);
      },
    });
  });

  /**
   * Handle plugin activation button click via AJAX.
   *
   * - Shows loading spinner
   * - Sends plugin slug to server for activation
   * - On success, updates button to "Activated" and reloads page
   * - On error or failure, resets button and removes loading state
   */

  jQuery(document).on("click", ".gf-activate-plugin-btn", function () {
    var button = jQuery(this);
    var pluginSlug = button.data("plugin");
    var loaderSpan = button.siblings(".loading-sign-active");
    loaderSpan.addClass("loading");
    // button.prop("disabled", true);
    jQuery.ajax({
      url: ajaxurl,
      type: "POST",
      data: {
        action: "gs_gravity_activate_plugin",
        plugin_slug: pluginSlug,
        security: jQuery("#gs_gravity_ajax_nonce").val(),
      },
      success: function (response) {
        if (response.success) {
          button.text("Activated"); // Show "Activated"
          button.prop("disabled", true);
          location.reload();
        } else {
          loaderSpan.removeClass("loading"); // Clear loader
          button.prop("disabled", false);
        }
      },
      error: function () {
        loaderSpan.removeClass("loading").text(""); // Clear loader
        button.prop("disabled", false);
      },
    });
  });

  /**
   * Handle plugin deactivation button click via AJAX.
   *
   * - Sends plugin slug to server for deactivation
   * - On success, shows alert and reloads the page
   * - On error, shows AJAX error alert
   */

  jQuery(".gf-deactivate-plugin").on("click", function () {
    var pluginSlug = jQuery(this).data("plugin");
    jQuery.ajax({
      url: ajaxurl,
      type: "POST",
      dataType: "json", // Ensure JSON response
      data: {
        action: "gs_gravity_deactivate_plugin",
        plugin_slug: pluginSlug,
        security: jQuery("#gs_gravity_ajax_nonce").val(),
      },
      success: function (response) {
        if (response.success) {
          alert(response.data); // Display success message
          location.reload();
        }
      },
      error: function (xhr, status, error) {
        alert("AJAX error: " + error);
      },
    });
  });
});

/** Slider for integration page  */
document.addEventListener("DOMContentLoaded", function () {
  document.querySelectorAll(".gsc-slider-wrapper").forEach(function (wrapper) {
    const slider = wrapper.querySelector(".gsc-slider");
    const slides = wrapper.querySelectorAll(".gsc-slide");
    const prevBtn = wrapper.querySelector(".gsc-nav.prev");
    const nextBtn = wrapper.querySelector(".gsc-nav.next");

    let current = 0;

    function updateSlider() {
      slider.style.transform = "translateX(" + -current * 100 + "%)";
    }

    nextBtn.addEventListener("click", function () {
      current = (current + 1) % slides.length;
      updateSlider();
    });

    prevBtn.addEventListener("click", function () {
      current = (current - 1 + slides.length) % slides.length;
      updateSlider();
    });
  });
});

/** pro Sheets Integration  popup */
jQuery(document).ready(function ($) {
  $("#gs_gravityforms_dro_option").on("change", function () {
    const value = $(this).val();

    if (value === "1") {
      $("#gscgff-confirm-manual-popup-pro").removeClass("d-none");
    }
  });

  // Close popup (Cancel button)
  $(document).on("click", ".gscgff-popup-close-pro", function () {
    $("#gscgff-confirm-manual-popup-pro").addClass("d-none");
    $("#gs_gravityforms_dro_option").val("0");
  });

  // Close popup on overlay click
  $(document).on("click", "#gscgff-confirm-manual-popup-pro", function (e) {
    if ($(e.target).is(this)) {
      $(this).addClass("d-none");
      $("#gs_gravityforms_dro_option").val("0");
    }
  });
});

jQuery(document).ready(function ($) {
  $("#gs_gravityforms_dro_option").on("change", function () {
    const value = $(this).val();

    if (value === "2") {
      $("#gscgff-confirm-service-popup-pro").removeClass("d-none");
    }
  });

  // Close popup (Cancel button)
  $(document).on("click", ".gscgff-popup-service-close-pro", function () {
    $("#gscgff-confirm-service-popup-pro").addClass("d-none");
    $("#gs_gravityforms_dro_option").val("0");
  });

  // Close popup on overlay click
  $(document).on("click", "#gscgff-confirm-service-popup-pro", function (e) {
    if ($(e.target).is(this)) {
      $(this).addClass("d-none");
      $("#gs_gravityforms_dro_option").val("0");
    }
  });
});

/**jQuery for save uninstall settings */
jQuery(document).ready(function ($) {
  const $checkbox = $("#gscgff_gravityform_uninstall_settings_free");
  const $saveBtn = $(".gscgff-uninstall-settings-save-free");
  const $msg = $("#gscgff-uninstall-msg-free");
  const $loader = $(".loading-uninstall-free");
  const $popup = $("#gscgff-confirm-uninstall-data-popup-free");

  // Page load → disable button
  $saveBtn.prop("disabled", true).addClass("common-disable");

  // Checkbox change
  $checkbox.on("change", function () {
    // If user tries to enable it → show popup
    if ($(this).is(":checked")) {
      // Uncheck temporarily
      $(this).prop("checked", false);

      // Show popup
      $popup.removeClass("d-none");

      return;
    }

    // Enable save button normally when unchecked
    $saveBtn.prop("disabled", false).removeClass("common-disable");
  });

  /* =========================
     POPUP CONFIRM BUTTON
     ========================= */

  $("#gscgff-confirm-enable-uninstall-free").on("click", function () {
    $checkbox.prop("checked", true);

    $popup.addClass("d-none");

    $saveBtn.prop("disabled", false).removeClass("common-disable");
  });

  /* =========================
     POPUP CANCEL BUTTON
     ========================= */

  $("#gscgff-cancel-uninstall-free").on("click", function () {
    $checkbox.prop("checked", false);

    $popup.addClass("d-none");
  });

  /* =========================
     SAVE SETTINGS
     ========================= */

  $saveBtn.on("click", function (e) {
    e.preventDefault();

    var isChecked = $checkbox.is(":checked");

    $.ajax({
      url: ajaxurl,
      type: "POST",
      dataType: "json",
      data: {
        action: "gscgff_save_uninstall_settings_ajax_free",
        uninstall_setting: isChecked ? 1 : 0,
        security: $("#gscgff-gravity-setting-ajax-nonce").val(),
      },

      beforeSend: function () {
        $loader.addClass("loading");
        $saveBtn.prop("disabled", true).addClass("common-disable");
      },

      success: function (response) {
        if (!response.success) return;

        $msg.removeClass("gsc-success gsc-error d-none");

        $msg
          .addClass("gsc-success")
          .text("Plugin preferences updated successfully.");

        setTimeout(function () {
          $msg.addClass("d-none").text("");
        }, 2000);
      },

      error: function () {
        $msg
          .removeClass("d-none")
          .addClass("gsc-error")
          .text("Something went wrong");

        $saveBtn.prop("disabled", false).removeClass("common-disable");
      },

      complete: function () {
        $loader.removeClass("loading");
      },
    });
  });
});

jQuery(document).ready(function (jQuery) {
  /**
   * Hide empty addon sections and mark them with a CSS class on page load.
   */

  jQuery(".gsheetconnector-addons-list").each(function () {
    if (jQuery(this).html().trim().length === 0) {
      jQuery(this).addClass("blank_div");
      jQuery(this).prev("div").hide();
    }
  });

  /**
   * Handle plugin install button click via AJAX.
   *
   * - Shows loading spinner
   * - Sends plugin slug and download URL to server
   * - On success, hides install button and shows activate button
   * - On error or failure, resets button state
   */

  jQuery(".gscgff-install-plugin-btn").on("click", function () {
    var button = jQuery(this);
    var pluginSlug = button.data("plugin");
    var downloadUrl = button.data("download");
    var loaderSpan = button
      .closest(".button-bar")
      .find(".loading-sign-install");

    loaderSpan.addClass("loading");
    button.prop("disabled", true);

    jQuery.ajax({
      url: ajaxurl,
      type: "POST",
      dataType: "json",
      data: {
        action: "gscgff_install_plugin",
        plugin_slug: pluginSlug,
        download_url: downloadUrl,
        security: jQuery("#gscgff-ajax-nonce").val(),
      },

      success: function (response) {
        loaderSpan.removeClass("loading");

        if (response.success) {
          // ✅ Install success
          button.hide();

          button
            .closest(".button-bar")
            .find(".gscgff-activate-plugin-btn")
            .show();
        } else {
          // ❌ Permission or other error → open popup
          jQuery(".popup-actions-active-msg-free").text(
            response.data.message ||
              "You do not have permission to install this plugin.",
          );

          jQuery("#gscgff-confirm-active-popup-free").removeClass("d-none");

          button.prop("disabled", false);
        }
      },

      error: function () {
        loaderSpan.removeClass("loading");

        jQuery(".popup-actions-active-msg-free").text(
          "Something went wrong. Please try again.",
        );

        jQuery("#gscgff-confirm-active-popup-free").removeClass("d-none");

        button.prop("disabled", false);
      },
    });
  });

  /**
   * Handle plugin activation button click via AJAX.
   *
   * - Shows loading spinner
   * - Sends plugin slug to server for activation
   * - On success, updates button to "Activated" and reloads page
   * - On error or failure, resets button and removes loading state
   */

  jQuery(document).on("click", ".gscgff-activate-plugin-btn", function () {
    var button = jQuery(this);
    var pluginSlug = button.data("plugin");
    var loaderSpan = button.siblings(".loading-sign-active");

    loaderSpan.addClass("loading");
    button.prop("disabled", true);

    jQuery.ajax({
      url: ajaxurl,
      type: "POST",
      dataType: "json",
      data: {
        action: "gscgff_activate_plugin",
        plugin_slug: pluginSlug,
        security: jQuery("#gscgff-ajax-nonce").val(),
      },

      success: function (response) {
        loaderSpan.removeClass("loading");

        if (response.success) {
          // ✅ Success → reload only
          location.reload();
        } else {
          // ❌ Permission denied → open popup
          jQuery(".popup-actions-active-msg-free").text(
            response.data.message ||
              "You do not have permission to activate this plugin.",
          );

          jQuery("#gscgff-confirm-active-popup-free").removeClass("d-none");

          button.prop("disabled", false);
        }
      },

      error: function () {
        loaderSpan.removeClass("loading");

        jQuery(".popup-actions-active-msg-free").text(
          "Something went wrong. Please try again.",
        );

        jQuery("#gscgff-confirm-active-popup-free").removeClass("d-none");

        button.prop("disabled", false);
      },
    });
  });

  /**
   * Handle plugin deactivation button click via AJAX.
   *
   * - Sends plugin slug to server for deactivation
   * - On success, shows alert and reloads the page
   * - On error, shows AJAX error alert
   */

  let selectedPluginSlug = "";
  // Open popup on deactivate click
  jQuery(".gscgff-deactivate-plugin").on("click", function (e) {
    selectedPluginSlug = jQuery(this).data("plugin");
    jQuery("#gscgff-confirm-dective-popup-free").removeClass("d-none");
  });
  // Cancel button
  jQuery("#gscgff-dective-popup-cancel-free").on("click", function () {
    jQuery("#gscgff-confirm-dective-popup-free").addClass("d-none");
    selectedPluginSlug = "";
  });

  // Confirm deactivate
  jQuery("#gscgff-deactive-popup-confirm-free").on("click", function () {
    if (!selectedPluginSlug) return;

    jQuery("#gscgff-confirm-dective-popup-free").addClass("d-none");
    jQuery(".gscgff-deactivate-plugin")
    

     jQuery(
      '.gscgff-deactivate-plugin[data-download="' + selectedPluginSlug + '"]',
    )
      .siblings(".loading-sign-deactive")
      .addClass("loading");

    jQuery.ajax({
      url: ajaxurl,
      type: "POST",
      dataType: "json",
      data: {
        action: "gscgff_deactivate_plugin",
        plugin_slug: selectedPluginSlug,
        security: jQuery("#gscgff-ajax-nonce").val(),
      },
      success: function (response) {
        if (response.success) {
          jQuery("#gscgff-confirm-dective-popup-free").addClass("d-none");
          var $btn = jQuery(".gscnjf-deactivate-plugin");
          $btn.removeClass("loading");
          location.reload();
        }
      },
    });
  });

  /*  filter */
  document.querySelectorAll(".market-tab").forEach((tab) => {
    tab.addEventListener("click", function () {
      let filter = this.dataset.filter;

      document
        .querySelectorAll(".market-tab")
        .forEach((t) => t.classList.remove("active"));

      this.classList.add("active");

      document.querySelectorAll(".gsc-market-item").forEach((card) => {
        if (filter === "all") {
          card.style.display = "block";
        } else {
          card.style.display = card.classList.contains(filter)
            ? "block"
            : "none";
        }
      });
    });
  });
});

/** close  error popup  in extenstion tab  */
jQuery("#gscgff-popup-active-free").on("click", function () {
  jQuery("#gscgff-confirm-active-popup-free").addClass("d-none");
  selectedPluginSlug = "";
});

/** JS for display auth method */
document.addEventListener("DOMContentLoaded", function () {
  var el = document.querySelector(".gscgff-selected-method");

  if (el && el.dataset.value && el.dataset.value.trim() !== "") {
    var badgeText = el.dataset.value.trim();

    document
      .querySelectorAll(".nav-tab-wrapper .nav-tab")
      .forEach(function (tab) {
        var href = tab.getAttribute("href") || "";

        if (href.indexOf("tab=integration") !== -1) {
          tab.style.position = "relative";

          if (tab.querySelector(".gscgff-selected-badge")) return;

          var badge = document.createElement("div");

          if (badgeText == "Auth Required") {
            badge.className = "gscgff-auth-required-selected-badge"; // ✅ IMPORTANT
            badge.textContent = badgeText;
          } else {
            badge.className = "gscgff-selected-badge"; // ✅ IMPORTANT
            badge.textContent = badgeText;
          }
          tab.appendChild(badge);
        }
      });
  }
});

/** add auth badge in GF inside of tab settings */
jQuery(document).ready(function ($) {
  if (
    typeof gscExtensionVars !== "undefined" &&
    gscExtensionVars.selected_method !== ""
  ) {
    $("nav.gform-settings__navigation a .label").each(function () {
      if ($(this).text().trim() === "Googlesheet") {
        if (!$(this).next(".gscgff-inner-tab-method-badge").length) {
          if (gscExtensionVars.selected_method == "Auth Required") {
            $(this).after(
              '<span class="gscgff-inner-tab-authrequired-badge">' +
                gscExtensionVars.selected_method +
                "</span>",
            );
          } else {
            $(this).after(
              '<span class="gscgff-inner-tab-method-badge">' +
                gscExtensionVars.selected_method +
                "</span>",
            );
          }
        }
      }
    });
  }
});

/** add auth badge in GF outer of tab settings */
jQuery(document).ready(function ($) {
  if (
    typeof gscExtensionVars !== "undefined" &&
    gscExtensionVars.selected_method !== ""
  ) {
    if (gscExtensionVars.selected_method == "") {
      $(
        '.simplebar-content a[href*="subview=gsheetconnector-gravity-forms"]',
      ).append(
        ' <span class="gscgff-outer-tab-authrequired-badge">' +
          gscExtensionVars.selected_method +
          "</span>",
      );
    } else {
      $(
        '.simplebar-content a[href*="subview=gsheetconnector-gravity-forms"]',
      ).append(
        ' <span class="gscgff-outer-tab-method-badge">' +
          gscExtensionVars.selected_method +
          "</span>",
      );
    }
  }
});

/** hide notice  */
jQuery(document).on("click", "#pro-dismiss-header-notice", function () {
  var nonce = jQuery("#gf-ajax-nonce").val();

  jQuery("#pro-notice-bar").hide();

  jQuery.post(ajaxurl, {
    action: "dismiss_pro_notice",
    nonce: nonce,
  });
});

jQuery(document).ready(function ($) {
  var el = $('a[href*="gsheetconnector-gravity-forms"] i.gform-icon');
  el.removeClass().addClass("dashicons dashicons-update-alt");
});

jQuery(document).ready(function ($) {
  var $field = $("#gform_setting_feedName");

  var $label = $field.find(".gform-settings-label");
  var $tooltip = $field.find(".gf_tooltip");

  $label.append($tooltip);
});

/* save button will enable then the all field input */
jQuery(document).ready(function ($) {
  var fields = [
    "#gf-gs-sheet-name",
    "#gf-gs-sheet-id",
    "#gf-gs-sheet-tab-name",
    "#gf-gs-tab-id",
    "#feedName",
  ];

  function fieldVal(id) {
    var el = $(id);
    return el.length ? el.val().trim() : "";
  }

  function isFormValid() {
    return fields.every(function (id) {
      return fieldVal(id) !== "";
    });
  }

  function toggleButton() {
    if (isFormValid()) {
      $("#gform-settings-save")
        .removeClass("disabled")
        .css({ "pointer-events": "auto", opacity: "1" });
      $("#sheet_url").removeClass("d-none");
    } else {
      $("#gform-settings-save")
        .addClass("disabled")
        .css({ "pointer-events": "none", opacity: "0.5" });
      $("#sheet_url").addClass("d-none");
    }
  }

  // Initial check
  toggleButton();

  // Listen to all fields
  $(document).on("keyup change", fields.join(", "), function () {
    toggleButton();
  });
});

jQuery(document).ready(function ($) {
  // CHECK ALL
  $("#checkall").on("change", function () {
    var isChecked = $(this).is(":checked");

    $(".gsgf-toggle").each(function () {
      if ($(this).is(":disabled")) return;

      $(this).prop("checked", isChecked);

      // Toggle UI class
      $(this)
        .closest(".gform-settings-field__toggle")
        .toggleClass("gform-field__toggle--on", isChecked);

      // Show/hide row
      var id = $(this).attr("id");
      $('.row_grvt[data-id="' + id + '"]').toggle(isChecked);
    });
  });

  // INDIVIDUAL TOGGLE
  $(document).on("change", ".gsgf-toggle", function () {
    var isChecked = $(this).is(":checked");

    $(this)
      .closest(".gform-settings-field__toggle")
      .toggleClass("gform-field__toggle--on", isChecked);

    var id = $(this).attr("id");
    $('.row_grvt[data-id="' + id + '"]').toggle(isChecked);

    // Update Check All
    var total = $(".gsgf-toggle:not(:disabled)").length;
    var checked = $(".gsgf-toggle:checked").length;

    $("#checkall").prop("checked", total === checked);
  });
});

jQuery(document).ready(function ($) {
  let totalSlides = $(
    ".notification-gscgff-slider-track .notification-gscgff-slide",
  ).length;

  if (totalSlides <= 1) {
  }

  function showNextSlide(currentSlide) {
    var track = currentSlide.closest(".notification-gscgff-slider-track");
    var slides = track.find(".notification-gscgff-slide");
    var currentIndex = slides.index(currentSlide);
    var nextIndex = currentIndex + 1;

    currentSlide.remove();

    slides = track.find(".notification-gscgff-slide");

    if (slides.length > 0) {
      if (nextIndex >= slides.length) {
        nextIndex = 0;
      }
      slides.hide().eq(nextIndex).show();
    }
    location.reload();
  }

  /** For JQuery for Dismiss notification */
  jQuery(document).on(
    "click",
    ".gscgff-review-close, .gscgff-review-dismiss-btn  , .gscgff-showpro-close, .gscgff-addons-close, .gscgff-enhance-btn-later, .gscgff-review-btn-later, .gscgff-enhance-close",
    function () {
      var key = jQuery(this).data("key");
      var currentSlide = jQuery(this).closest(".notification-gscgff-slide");

      jQuery.post(
        ajaxurl,
        {
          action: "gscgff_dismiss_notice",
          key: key,
          security: jQuery("#gf-ajax-nonce").val(),
        },
        function () {
          showNextSlide(currentSlide);
        },
      );
    },
  );

  /** For JQuery for snooze notification */
  jQuery(document).on(
    "click",
    ".gscgff-review-btn-later, .gscgff-Showpro-btn-later, .gscgff-addons-btn-later",
    function () {
      var key = jQuery(this).data("key");
      var currentSlide = jQuery(this).closest(".notification-gscgff-slide");

      jQuery.post(
        ajaxurl,
        {
          action: "gscgff_snooze_notice",
          key: key,
          security: jQuery("#gf-ajax-nonce").val(),
        },
        function () {
          showNextSlide(currentSlide);
        },
      );
    },
  );
});

/** notificatin slider arrow button will hide when slider is 1 or 0 */
jQuery(document).ready(function ($) {
  if ($(".notification-gscgff-slide").length <= 1) {
    $(".notification-gscgff-slider-arrows").hide();
  }

  if ($(".notification-gscgff-slide").length == 0) {
    $(".notification-gscgff-notice-slider").hide();
  }

  $(".gravity-free-counter").each(function () {
    let $this = $(this);
    let countTo = parseFloat($this.attr("data-count"));

    $({ countNum: 0 }).animate(
      {
        countNum: countTo,
      },
      {
        duration: 2500,
        easing: "swing",

        step: function () {
          if (countTo % 1 !== 0) {
            $this.text(this.countNum.toFixed(1));
          } else {
            $this.text(Math.floor(this.countNum));
          }
        },

        complete: function () {
          if (countTo % 1 !== 0) {
            $this.text(countTo.toFixed(1));
          } else {
            $this.text(countTo);
          }
        },
      },
    );
  });
});

/***new slider for without permission for existing method */
document.addEventListener("DOMContentLoaded", function () {
  document.querySelectorAll(".gsc-slider-wrapper").forEach(function (wrapper) {
    const slider = wrapper.querySelector(".gsc-slider");
    const slides = wrapper.querySelectorAll(".gsc-slide");
    const prevBtn = wrapper.querySelector(".gsc-nav.prev");
    const nextBtn = wrapper.querySelector(".gsc-nav.next");
    let current = 0;
    function updateSlider() {
      slider.style.transform = "translateX(" + -current * 100 + "%)";
    }
    nextBtn?.addEventListener("click", function () {
      current = (current + 1) % slides.length;
      updateSlider();
    });
    prevBtn?.addEventListener("click", function () {
      current = (current - 1 + slides.length) % slides.length;
      updateSlider();
    });
    /*  attach function */
    wrapper.goToSlide = function (index) {
      current = index;
      updateSlider();
    };
  });

  /*  AUTO MOVE TO STEP 4   */
  setTimeout(function () {
    const errorBox = document.querySelector(".gscgff-permission-error");
    const target = document.querySelector(".gscgff-connection-guide-slider");
    if (!errorBox) {
      /* console.log("No permission error"); */
      return;
    }
    if (!target) {
      /* console.log("Slider not found"); */
      return;
    }
    if (target.goToSlide) {
      target.goToSlide(3);
      target.scrollIntoView({
        behavior: "smooth",
        block: "center",
      });
      console.log("Auto moved to Step 4");
    } else {
      console.log("goToSlide not available");
    }
  }, 800);
});

/** when the return auth with code will scroll down to token save button */
jQuery(document).ready(function ($) {
  /* Check if URL has "code" parameter */
  const code = new URLSearchParams(window.location.search).get("code");

  if (!code) return;

  /*possible targets */
  const selectors = ["#gfgs-code"];

  let target = null;

  /* find which ID exists  */
  for (let sel of selectors) {
    if (document.querySelector(sel)) {
      target = sel;
      break;
    }
  }

  if (target) {
    window.location.hash = target.replace("#", "");

    document.querySelector(target).scrollIntoView({
      behavior: "smooth",
      block: "start",
    });
  }
});

/** Reset sheet details */
jQuery(document).ready(function ($) {
  jQuery(".gf-sheet-reset-button").on("click", function () {
    jQuery(
      "#gf-gs-sheet-name, #gf-gs-sheet-id, #gf-gs-sheet-tab-name, #gf-gs-tab-id",
    ).val("");
    jQuery("#sheet_url").addClass("d-none");
    jQuery(".gf-sheet-reset-button").addClass("d-none");
    jQuery("#gform-settings-save")
      .addClass("disabled")
      .css({ "pointer-events": "none", opacity: "0.5" });
  });
});

/** Jquery for select auth method */
document.addEventListener("DOMContentLoaded", function () {
  document
    .querySelectorAll("select.gs_gravityforms_dro_option")
    .forEach(function (select) {
      /*  skip if already converted*/
      if (select.classList.contains("auto-processed")) return;
      select.classList.add("auto-processed");

      /* hide original select */
      select.style.display = "none";

      /* wrapper */
      const wrapper = document.createElement("div");
      wrapper.className = "auto-select";

      /* display */
      const display = document.createElement("div");
      display.className = "auto-select-display";

      /* options container */
      const optionsBox = document.createElement("div");
      optionsBox.className = "auto-select-options";

      /* set selected option text */
      function setSelectedText() {
        const selectedOption = select.options[select.selectedIndex];
        display.innerText = selectedOption ? selectedOption.text : "Select";
      }

      /* build options */
      Array.from(select.options).forEach(function (option, index) {
        const item = document.createElement("div");
        item.className = "auto-select-option";
        item.innerText = option.text;

        if (option.selected) {
          item.classList.add("selected");
        }

        item.addEventListener("click", function () {
          /*  update select value */
          select.selectedIndex = index;

          /*  update display */
          display.innerText = option.text;

          /*  update selected class */
          optionsBox
            .querySelectorAll(".auto-select-option")
            .forEach(function (el) {
              el.classList.remove("selected");
            });

          item.classList.add("selected");

          /*  close dropdown */
          optionsBox.style.display = "none";

          /*  trigger change event */
          select.dispatchEvent(new Event("change", { bubbles: true }));
        });

        optionsBox.appendChild(item);
      });

      /*  toggle dropdown */
      display.addEventListener("click", function (e) {
        e.stopPropagation();

        document
          .querySelectorAll(".auto-select-options")
          .forEach(function (box) {
            if (box !== optionsBox) box.style.display = "none";
          });

        optionsBox.style.display =
          optionsBox.style.display === "block" ? "none" : "block";
      });

      /*  assemble */
      wrapper.appendChild(display);
      wrapper.appendChild(optionsBox);

      select.parentNode.insertBefore(wrapper, select);
      wrapper.appendChild(select);

      /*  initialize selected value */
      setSelectedText();

      /*  update if changed externally */
      select.addEventListener("change", setSelectedText);
    });

  /*  close dropdown on outside click */
  document.addEventListener("click", function (e) {
    document.querySelectorAll(".auto-select-options").forEach(function (box) {
      if (!box.parentElement.contains(e.target)) {
        box.style.display = "none";
      }
    });
  });
});

/** Clear Debug Log in integration tab */
jQuery(document).on("click", ".gscgff-clear-logs-btn", function (e) {
  e.preventDefault();

  var $btn = jQuery(this);
  var $loader = jQuery(".gscgff-copy-logs-loading");

  $loader.addClass("loading");

  jQuery.ajax({
    url: ajaxurl,
    type: "POST",
    data: {
      action: "gscgff_clear_error_logs",
      nonce: jQuery("#gf-ajax-nonce").val(),
    },
    success: function (response) {
      if (response && response.success) {
        // Remove any older message so they don't stack.
        jQuery(".position-relative-copy").remove();

        var msgDiv = jQuery(
          '<div class="gsc-copy-msg">Logs cleared</div>'
        );

        $btn.after(msgDiv); // or: $btn.parent().append(msgDiv);

        setTimeout(function () {
          msgDiv.fadeOut(300, function () {
            jQuery(this).remove();
            location.reload(); // reload after the message has finished
          });
        }, 3000);
      }
    },
    complete: function () {
      $loader.removeClass("loading"); // runs on success and on failure
    },
  });
});


jQuery(function ($) {
  "use strict";

  /**
   * Wires up one notice block (editor, live preview, enable toggle) so
   * Privacy Policy and GDPR behave identically.
   *
   * The live preview target is the notice markup rendered inside the
   * "Form Preview" embed by gscgff_append_frontend_privacy_notice()
   * (identified by cssClass). That embed's HTML is swapped wholesale when the
   * previewed form changes, so the node is looked up fresh on every edit (and
   * created on the fly if the notice isn't enabled/saved yet).
   */
  function initNoticeBlock(prefix, editorId, cssClass) {
    var $editorTextarea = $("#" + editorId);
    var $enable = $("#" + prefix + "_enable");
    if (!$editorTextarea.length) {
      return null;
    }

    function getPreviewNode() {
      if (!cssClass) {
        return $();
      }
      var $wrap = $("#gscgff_form_preview");
      var $node = $wrap.find("." + cssClass);
      if (!$node.length && $wrap.length) {
        $node = $('<div class="' + cssClass + '"></div>').appendTo($wrap);
      }
      return $node;
    }

    // The Visual tab is TinyMCE; the Code tab edits the textarea directly.
    // Read from whichever is currently active.
    function getContent() {
      if (typeof tinymce !== "undefined") {
        var ed = tinymce.get(editorId);
        if (ed && !ed.isHidden()) {
          return ed.getContent();
        }
      }
      return $editorTextarea.val();
    }

    function applyText() {
      getPreviewNode().html(getContent());
    }

    function applyEnabled() {
      var isOn = !$enable.length || $enable.is(":checked");
      getPreviewNode().toggle(isOn);
    }

    // applyAll() runs on setup and after every preview reload. Only
    // visibility is synced there: the server-rendered text is already
    // correct, and re-reading a TinyMCE editor that has just been
    // (re)initialized often returns an empty string.
    function applyAll() {
      applyEnabled();
    }

    $editorTextarea.on("input", applyText);
    $(document).on("tinymce-editor-init", function (e, editor) {
      if (editor.id === editorId) {
        editor.on("input change keyup SetContent Undo Redo", applyText);
      }
    });

    $enable.on("change", applyEnabled);

    applyAll();

    return {
      editorId: editorId,
      enable: $enable,
      applyAll: applyAll,
      getContent: getContent,
    };
  }

  // The notices are rendered right after the form; keep them outside any
  // scrolling container so they are always fully visible in the preview.
  function moveNoticesOutOfPreviewScroll() {
    var $wrap = $("#gscgff_form_preview");
    if (!$wrap.length) {
      return;
    }
    $wrap
      .find(".gscgff-frontend-gdpr-notice, .gscgff-frontend-privacy-notice")
      .appendTo($wrap);
  }

  function syncSectionVisibility() {
    var gdprOn = $("#gscgff_gdpr_enable").is(":checked");
    var privacyOn = $("#gscgff_privacy_enable").is(":checked");
    var brandingOn = $("#gscgff_branding_enable").is(":checked");

    $(".gdpr-section").toggleClass("d-none", !gdprOn);
    $(".gdpr-privacy-section").toggleClass("d-none", !privacyOn);
    $(".gsc-branding-section").toggleClass("d-none", !brandingOn);
  }

  // A TinyMCE editor that initializes while its container is display:none
  // never renders its iframe correctly -- getContent() keeps returning an
  // empty string, so Save would store empty text. Re-create the editor once
  // its section becomes visible.
  function refreshHiddenEditor(editorId) {
    if (typeof tinymce === "undefined" || !editorId) {
      return;
    }
    var editor = tinymce.get(editorId);
    if (!editor || !editor.initialized) {
      return;
    }
    tinymce.execCommand("mceRemoveEditor", false, editorId);
    tinymce.execCommand("mceAddEditor", false, editorId);
  }

  $("#gscgff_gdpr_enable").on("change", function () {
    syncSectionVisibility();
    if ($(this).is(":checked")) {
      refreshHiddenEditor("gscgfpgdprtext");
    }
  });

  $("#gscgff_privacy_enable").on("change", function () {
    syncSectionVisibility();
    if ($(this).is(":checked")) {
      refreshHiddenEditor("gscgfpprivacytext");
    }
  });

  $("#gscgff_branding_enable").on("change", syncSectionVisibility);

  syncSectionVisibility();

  // The Privacy Policy notice is intentionally not live-previewed: on the
  // real front end it only appears on the designated Privacy Policy page.
  var privacyBlock = initNoticeBlock("gscgff_privacy", "gscgfpprivacytext");
  var gdprBlock = initNoticeBlock(
    "gscgff_gdpr",
    "gscgfpgdprtext",
    "gscgff-frontend-gdpr-notice",
  );

  $("#gscgff_privacy_save").on("click", function () {
    var $btn = $(this);
    var $loader = $(".gscgff_privacy_loder");
    var $msg = $("#gscgff-privacy-popup");

    $loader.addClass("loading");
    $btn.prop("disabled", true);

    var data = {
      action: "gscgff_save_privacy_setting",
      nonce: $("#gscgff-privacy-setting-ajax-nonce").val(),
    };

    if ($("#gscgff_branding_enable").length) {
      data.gscgff_branding_enable = $("#gscgff_branding_enable").is(":checked")
        ? 1
        : 0;
      data.gscgff_branding_display =
        $('input[name="gscgff_branding_display"]:checked').val() || "visible";
      data.gscgff_branding_nofollow = $(
        'input[name="gscgff_branding_nofollow"]',
      ).is(":checked")
        ? 1
        : 0;
    }

    if (privacyBlock) {
      data.gscgff_privacy_enable = privacyBlock.enable.is(":checked") ? 1 : 0;
      data.gscgff_privacy_text = privacyBlock.getContent();
    }

    if (gdprBlock) {
      data.gscgff_gdpr_enable = gdprBlock.enable.is(":checked") ? 1 : 0;
      data.gscgff_gdpr_text = gdprBlock.getContent();
    }

    $.ajax({
      url: ajaxurl,
      type: "POST",
      dataType: "json",
      data: data,
      success: function () {
        $msg.removeClass("d-none");
      },
      error: function () {
        $msg.removeClass("d-none gsc-success");
      },
      complete: function () {
        $loader.removeClass("loading");
        $btn.prop("disabled", false);

        setTimeout(function () {
          $msg.addClass("d-none");
          location.reload();
        }, 2500);
      },
    });
  });

  var previewXhr = null;

  $("#gscgff_preview_form").on("change", function () {
    var formId = $(this).val();
    var $preview = $("#gscgff_form_preview");
    var $previewLoader = $("#gscgff_preview_loader");

    if (previewXhr) {
      previewXhr.abort();
      previewXhr = null;
    }

    if (!formId) {
      $previewLoader.hide();
      $preview.html("");
      return;
    }

    $previewLoader.show();
    $preview.addClass("gscgff-preview-loading").html("");

    previewXhr = $.ajax({
      url: ajaxurl,
      type: "POST",
      dataType: "json",
      data: {
        action: "gscgff_preview_form",
        form_id: formId,
        nonce: $("#gscgff-privacy-setting-ajax-nonce").val(),
      },
      success: function (response) {
        if (
          response &&
          response.success &&
          response.data &&
          response.data.html
        ) {
          $preview.html(response.data.html);
        } else {
          var msg =
            response && response.data && response.data.message
              ? response.data.message
              : "Unable to load form preview.";
          $preview.text(msg);
        }

        moveNoticesOutOfPreviewScroll();

        if (privacyBlock) {
          privacyBlock.applyAll();
        }
        if (gdprBlock) {
          gdprBlock.applyAll();
        }
      },
      error: function (xhr, status) {
        if (status === "abort") return; // ignore our own aborts
        $preview.text("Unable to load form preview.");
      },
      complete: function (_xhr, status) {
        // An aborted request means a newer one is in flight; keep the loader.
        if (status === "abort") return;
        $previewLoader.hide();
        $preview.removeClass("gscgff-preview-loading");
        previewXhr = null;
      },
    });
  });

  // Load the first form's preview on page load.
  $("#gscgff_preview_form").trigger("change");
});

/* Google Sheets feed list: import a feed from an exported JSON file. */
jQuery(function ($) {
  var $import = $(".gscgff-import");
  if (!$import.length) {
    return;
  }

  var $popup = $import.find(".gscgff-import__popup");
  var $form = $import.find(".gscgff-import__form");
  var $message = $import.find(".gscgff-import__message");
  var $submit = $import.find(".gscgff-import__submit");
  var $loader = $import.find(".gscgff-import__loader");

  /* Gravity Forms prints "Add New" in the table's top navigation; put Import beside it. */
  var $open = $import.find(".gscgff-import__open").removeClass("d-none");
  $("#gform-settings .tablenav.top .alignright").first().append(" ", $open);

  function showImportMessage(text, success) {
    $message
      .removeClass("d-none gsc-success gsc-error")
      .addClass(success ? "gsc-success" : "gsc-error")
      .text(text);
  }

  /* The file input is hidden, so show the chosen file name in the upload box. */
  var $fileName = $import.find(".gscgff-import__filename");
  var fileHint = $fileName.text();

  $import.on("change", ".gscgff-import__file", function () {
    $fileName.text(this.files.length ? this.files[0].name : fileHint);
    $message.addClass("d-none");
  });

  function closeImportPopup() {
    $popup.addClass("d-none");
    $form[0].reset();
    $fileName.text(fileHint);
    $message.addClass("d-none");
  }

  $open.on("click", function () {
    $popup.removeClass("d-none");
  });

  $import.on("click", ".gscgff-import__close", closeImportPopup);

  $(document).on("keydown", function (event) {
    if (event.key === "Escape") {
      closeImportPopup();
    }
  });

  $form.on("submit", function (event) {
    event.preventDefault();
    $message.addClass("d-none");
    $submit.prop("disabled", true);
    $loader.addClass("loading");

    $.ajax({
      url: ajaxurl,
      type: "POST",
      data: new FormData(this),
      processData: false,
      contentType: false,
      dataType: "json",
    })
      .done(function (response) {
        $loader.removeClass("loading");
        if (response && response.success) {
          showImportMessage(response.data.message, true);
          /* Give the user time to read the message before opening the feed list. */
          setTimeout(function () {
            window.location.href = response.data.redirect;
          }, 1500);
          return;
        }
        $submit.prop("disabled", false);
        showImportMessage((response && response.data) || $form.data("error"), false);
      })
      .fail(function (xhr) {
        $loader.removeClass("loading");
        $submit.prop("disabled", false);
        showImportMessage((xhr.responseJSON && xhr.responseJSON.data) || $form.data("error"), false);
      });
  });
});


/* ===== Webhooks tab (since 1.7.1) ===== */
/**
 * Toggle visibility of the add-feed form and buttons on click.
 *
 * @since 1.0.0
 */
/* Hide the close-feed button initially */
jQuery(document).ready(function () {
    jQuery("#close-feed").hide();
    jQuery(".gscgff-webhook-create").hide();
    /*  Show the add-feed form and toggle buttons*/
    jQuery(document).on("click", "#add-new-webhook", function () {
        /* Free version: one webhook feed only. Show the upgrade popup instead of the form. */
        if (String(jQuery(this).attr("data-limit-reached")) === "1") {
            jQuery(".gsc-webhook-list__limit-popup").removeClass("d-none");
            return;
        }
        jQuery(".gscgff-webhook-create").show();
        jQuery("#add-new-webhook").hide();
        jQuery("#close-feed").show();
    });

    jQuery(document).on("click", ".gsc-webhook-list__limit-close", function () {
        jQuery(".gsc-webhook-list__limit-popup").addClass("d-none");
    });

    jQuery(document).on("click", ".gsc-webhook-list__limit-popup", function (event) {
        /* Click on the dark overlay (outside the dialog) closes it. */
        if (event.target === this) {
            jQuery(this).addClass("d-none");
        }
    });

    jQuery(document).on("keydown", function (event) {
        if ("Escape" === event.key) {
            jQuery(".gsc-webhook-list__limit-popup").addClass("d-none");
        }
    });

    // Hide the add-feed form and toggle buttons
    jQuery(document).on("click", "#close-feed", function (event) {
        event.preventDefault(); // Prevent default link behavior
        jQuery("#add-new-webhook").show();
        jQuery("#close-feed").hide();
        jQuery(".gscgff-webhook-create").hide();
    });
});


 jQuery(document).on("click", ".gsc-gravity-webhook-btn", function (e) {
        e.preventDefault();
        var $name = jQuery(".webhookname");
        var $form = jQuery(".gsc_webhook_form_ids");
        var webhook_name = $name.val().trim();
        var gravityformsid = $form.val();

        // Hide old messages
        jQuery(".webhook-success-message").hide().html("");
        jQuery(".webhook-error-message").hide().html("");

        // Show the error under each empty field.
        $name.siblings(".input-msg").toggleClass("d-none", webhook_name !== "");
        $form.siblings(".input-msg").toggleClass("d-none", gravityformsid !== "");

        if (webhook_name !== "" && gravityformsid !== "") {
            // Show loader
            jQuery(".gravity-fetch-load").addClass("loading");

            jQuery.post(
                ajaxurl,
                {
                    action: "gscgff_save_webhook",
                    security: jQuery("#gscgff-webhook-nonce").val(),
                    webhook_name: webhook_name,
                    gravityformsid: gravityformsid,
                },
                function (response) {
                    // Hide loader
                    jQuery(".gravity-fetch-load").removeClass("loading");

                    if (response.success) {
                        //  SUCCESS MESSAGE SHOW
                        jQuery(".webhook-success-message").text(response.data.message).fadeIn(200);

                        // Reset fields
                        jQuery(".webhookName").val("");
                        jQuery(".gsc-gravityforms").val("");

                        // Optional reload
                        setTimeout(function () {
                            location.reload();
                        }, 1000);
                    } else {

                        jQuery(".webhook-error-message").html(response.data).fadeIn(200);

                        setTimeout(function () {
                            jQuery(".webhook-error-message").fadeOut(300);
                        }, 2000);
                    }
                },
                "json",
            );
        }
    });

 // Clear a field's error as soon as it has a value.
 jQuery(document).on("input change", ".webhookname, .gsc_webhook_form_ids", function () {
    if (jQuery(this).val().trim() !== "") {
        jQuery(this).siblings(".input-msg").addClass("d-none");
    }
 });


/* Webhook editor: field mapping rows, test data and save. */
jQuery(function ($) {
  /* Show the field mapping of the newly selected Gravity Form. */
  $(document).on("change", "#gsc-webhook-form", function () {
    var data = ($(this).data("forms") || {})[$(this).val()];
    var $form = $(this).closest("form");
    var $rows = $form.find(".gsc-webhook-editor__mapping-rows");
    var template = document.getElementById("gsc-webhook-editor__row-template");

    if (!data || !template) {
      return;
    }

    /* The row template (used when the form changes) must offer the new form's fields. */
    var fieldSelect = template.content.querySelector(".gsc-webhook-editor__field-select");
    $(fieldSelect).children().not(":first").remove(); // Keep "Select a field".
    var container = fieldSelect;
    var openGroup = "";
    data.fields.forEach(function (field) {
      var group = field.group || "";
      /* Fields are listed under their group heading, as in Gravity Forms' feed field map. */
      if (group !== openGroup) {
        container = fieldSelect;
        if (group) {
          container = document.createElement("optgroup");
          container.label = group;
          fieldSelect.appendChild(container);
        }
        openGroup = group;
      }
      container.appendChild(new Option(field.label, field.id));
    });

    $rows.empty();
    $.each(data.mapping, function (index, row) {
      var $row = $(template.innerHTML.trim().replace(/__index__/g, index));
      /* The select is only a read-only label; the hidden input carries the value that is saved. */
      $row.find(".gsc-webhook-editor__field-select").val(row.field_id);
      $row.find('input[name$="[field_id]"]').val(row.field_id);
      $row.find('input[name$="[key]"]').val(row.key);
      $rows.append($row);
    });
    $rows.attr("data-next-index", data.mapping.length);

    $form
      .find(".gsc-webhook-editor__ajax-message")
      .removeClass("gsc-success gsc-error")
      .empty();
  });

  /* The editor is only sent through AJAX, never submitted by the browser. */
  $(document).on("submit", ".gsc-webhook-editor__card", function (e) {
    e.preventDefault();
  });

  /* The webhook can only be enabled while both its name and URL are filled in. */
  function syncWebhookEnableState($form) {
    var $toggle = $form.find('input[name="enabled"]');
    var $label = $toggle.closest(".gsc-webhook-editor__enable");
    var ready =
      $.trim($form.find('[name="feed_name"]').val()) !== "" &&
      $.trim($form.find('[name="webhook_url"]').val()) !== "";

    if (!ready) {
      $toggle.prop("checked", false);
    }

    $toggle.prop("disabled", !ready);
    $label.toggleClass("is-locked", !ready);
    $label.attr("title", ready ? "" : $label.data("locked-title") || "");
    syncWebhookTestButton($form);
  }

  /* Send Test Data only works while Enable Webhook is on. */
  function syncWebhookTestButton($form) {
    var isOn = $form.find('input[name="enabled"]').is(":checked");

    $form.find(".gsc-webhook-editor__test").prop("disabled", !isOn);
  }

  $(document).on("change", '.gsc-webhook-editor__card input[name="enabled"]', function () {
    syncWebhookTestButton($(this).closest("form"));
  });

  $(document).on(
    "input change",
    '.gsc-webhook-editor__card [name="feed_name"], .gsc-webhook-editor__card [name="webhook_url"]',
    function () {
      /* Clear a field's error as soon as it has a value. */
      if ($.trim($(this).val()) !== "") {
        $(this).siblings(".input-msg").addClass("d-none");
      }
      syncWebhookEnableState($(this).closest("form"));
    }
  );

  $(".gsc-webhook-editor__card").each(function () {
    syncWebhookEnableState($(this));
  });

  function sendWebhookForm($button, action) {

    var $form = $button.closest("form");
    var $message = $form.find(".gsc-webhook-editor__ajax-message");
    var $buttons = $form.find("button.gsc-webhook-editor__button");
    var originalLabel = $button.text();
    var data = $form.serializeArray();
    var $empty = $();

    /* Show the error under each empty field instead of sending the request. */
    $form.find('[name="feed_name"], [name="webhook_url"]').each(function () {
      var isEmpty = $.trim($(this).val()) === "";
      $(this).siblings(".input-msg").toggleClass("d-none", !isEmpty);
      if (isEmpty) {
        $empty = $empty.add(this);
      }
    });

    if ($empty.length) {
      clearTimeout($message.data("hideTimer"));
      $message.removeClass("gsc-success gsc-error").empty();
      /* Scroll up to the first empty field, leaving room for its label below the admin bar. */
      $empty[0].focus({ preventScroll: true });
      $("html, body")
        .stop()
        .animate({ scrollTop: Math.max(0, $empty.first().closest(".gsc-webhook-editor__field").offset().top - 80) }, 400);
      return;
    }

    jQuery(".gravity-fetch-load").addClass('loading');

    data.push({ name: "action", value: action });
    data.push({
      name: "security",
      value: $form.find('[name="gsc_webhook_nonce"]').val(),
    });

    function showMessage(isSuccess, response) {
      var message =
        response && response.data && response.data.message
          ? response.data.message
          : $form.data("error");

      $message.addClass(isSuccess ? "gsc-success" : "gsc-error").text(message);

      /* Success messages disappear after 3 seconds; errors stay until the next action. */
       jQuery(".gravity-fetch-load").removeClass('loading');
      if (isSuccess) {
        $message.data(
          "hideTimer",
          setTimeout(function () {
            $message.removeClass("gsc-success gsc-error").empty();
          }, 3000)
        );
      }
    }

    clearTimeout($message.data("hideTimer"));
    $message.removeClass("gsc-success gsc-error").empty();
    $buttons.prop("disabled", true);
    $button.text($button.data("busy-label"));

    $.ajax({
      url: ajaxurl,
      type: "POST",
      dataType: "json",
      data: data,
    })
      .done(function (response) {
        showMessage(!!(response && response.success), response);
      })
      .fail(function (xhr) {
        showMessage(false, xhr.responseJSON);
      })
      .always(function () {
        $buttons.prop("disabled", false);
        $button.text(originalLabel);
        syncWebhookTestButton($form);
      });
  }

  $(document).on("click", ".gs-edit-webhook", function () {
    sendWebhookForm($(this), "gscgff_update_webhook");
  });

  $(document).on("click", ".gsc-webhook-editor__test", function () {
    sendWebhookForm($(this), "gscgff_test_webhook");
  });
});

/* Webhook listing: full URL tooltip. Appended to <body> so the scrolling table wrapper cannot clip it. */
jQuery(function ($) {
  var $tip = null;

  function hideTip() {
    if ($tip) {
      $tip.remove();
      $tip = null;
    }
  }

  $(document)
    .on("mouseenter", ".gsc-webhook-list__url[data-full-url]", function () {
      var $cell = $(this);
      hideTip();
      $tip = $('<div class="gsc-webhook-list__tooltip" role="tooltip"></div>')
        .text($cell.attr("data-full-url"))
        .appendTo("body");

      var rect = this.getBoundingClientRect();
      var tipWidth = $tip.outerWidth();
      var tipHeight = $tip.outerHeight();
      var left = Math.max(8, Math.min(rect.left, $(window).width() - tipWidth - 8));
      // Anchor to the text, not the padded cell edge, so the gap stays small.
      var style = window.getComputedStyle(this);
      var textTop = rect.top + (parseFloat(style.paddingTop) || 0);
      var textBottom = rect.bottom - (parseFloat(style.paddingBottom) || 0);
      var top = textTop - tipHeight - 4;
      if (top < 8) {
        top = textBottom + 4; // not enough room above, show below
      }
      $tip.css({ left: left, top: top });
    })
    .on("mouseleave", ".gsc-webhook-list__url[data-full-url]", hideTip);

  $(window).on("scroll resize", hideTip);
  $(document).on("scroll", ".gsc-webhook-list__table-wrap", hideTip);
  $(".gsc-webhook-list__table-wrap").on("scroll", hideTip);
});

/* Webhook listing: enable/disable and delete. */
jQuery(function ($) {
  function showWebhookError($list, response) {
    var message =
      response && response.data && response.data.message
        ? response.data.message
        : $list.data("error");

    $list
      .find(".gsc-webhook-list__message")
      .addClass("notice notice-error")
      .text(message);
  }

  function setWebhookStatus($toggle, isEnabled) {
    $toggle.prop("checked", isEnabled);
  }

  $(document).on("change", ".gsc-webhook-list__toggle", function () {
    var $toggle = $(this);
    var $list = $toggle.closest(".gsc-webhook-list");
    var isEnabled = $toggle.is(":checked");

    $list
      .find(".gsc-webhook-list__message")
      .removeClass("notice notice-error")
      .empty();
    $toggle.prop("disabled", true);

    $.post(
      ajaxurl,
      {
        action: "gscgff_toggle_webhook",
        security: $list.data("nonce"),
        webhook_id: $toggle.data("webhook-id"),
        enabled: isEnabled ? 1 : 0,
      },
      null,
      "json",
    )
      .done(function (response) {
        if (response && response.success) {
          setWebhookStatus($toggle, isEnabled);
        } else {
          setWebhookStatus($toggle, !isEnabled);
          showWebhookError($list, response);
        }
      })
      .fail(function (xhr) {
        setWebhookStatus($toggle, !isEnabled);
        showWebhookError($list, xhr.responseJSON);
      })
      .always(function () {
        $toggle.prop("disabled", false);
      });
  });

  function closeDeletePopup($list) {
    $list.find(".gsc-webhook-list__popup").addClass("d-none");
    $list.find(".gsc-webhook-list__popup-confirm").prop("disabled", false);
  }

  /* Open the confirmation popup for the clicked webhook. */
  $(document).on("click", ".gsc-webhook-list__button--delete", function () {
    var $button = $(this);
    var $popup = $button
      .closest(".gsc-webhook-list")
      .find(".gsc-webhook-list__popup");

    $popup.data("webhook-id", $button.data("webhook-id")).removeClass("d-none");
    $popup.find(".gsc-webhook-list__popup-cancel").trigger("focus");
  });

  $(document).on("click", ".gsc-webhook-list__popup-cancel", function () {
    closeDeletePopup($(this).closest(".gsc-webhook-list"));
  });

  $(document).on("keydown", function (e) {
    if ("Escape" === e.key) {
      closeDeletePopup($(".gsc-webhook-list"));
    }
  });

  $(document).on("click", ".gsc-webhook-list__popup-confirm", function () {
    var $confirm = $(this);
    var $list = $confirm.closest(".gsc-webhook-list");
    var webhookId = $list.find(".gsc-webhook-list__popup").data("webhook-id");

    /* Show the loader only on the row of the webhook being deleted. */
    var $loader = $list
      .find(".gsc-webhook-list__button--delete")
      .filter(function () {
        return String($(this).data("webhook-id")) === String(webhookId);
      })
      .closest(".gsc-webhook-list__actions")
      .find(".gscgff-loading-webhook");

    /* Close the popup right away; the id is already captured above. */
    closeDeletePopup($list);
    $loader.addClass("loading");

    $.post(
      ajaxurl,
      {
        action: "gscgff_delete_webhook",
        security: $list.data("nonce"),
        webhook_id: webhookId,
      },
      null,
      "json",
    )
      .done(function (response) {
        if (response && response.success) {
          $loader.removeClass("loading");
          /* .webhook-success-message lives in the hidden create form, so use the list's own message area. */
          $list
            .find(".gsc-webhook-list__message")
            .removeClass("notice notice-error")
            .addClass("gsc-msg gsc-success fw-400 text-dark text-center")
            .text($list.data("deleted") || "Webhook Feed deleted successfully.");
          /* Give the user time to read the message before reloading. */
          setTimeout(function () {
            window.location.reload();
          }, 1500);
          return;
        }
        $loader.removeClass("loading");
        showWebhookError($list, response);
      })
      .fail(function (xhr) {
        $loader.removeClass("loading");
        showWebhookError($list, xhr.responseJSON);
      });
  });
});
