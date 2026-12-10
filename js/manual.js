$(document).ready(function () {
  console.log("✅ manual.js loaded");

  function trackClick(buttonType) {
    if (!buttonType) return;

    const url =
      "https://" +
      window.location.hostname +
      "/set_counter_hour.php?button_type=" +
      encodeURIComponent(buttonType) +
      "&_=" +
      new Date().getTime();

    $.ajax({
      url: url,
      type: "get",
      dataType: "json",
      success: function (result) {
        console.log("✅ تم تسجيل النقرة:", buttonType, result);
      },
      error: function (xhr, status, error) {
        console.error("❌ فشل تسجيل النقرة:", buttonType, error);
      },
    });
  }

  $(document).on("click", "a[href], button", function () {
    const $el = $(this);

    // منع التكرار لنفس النقرة
    if ($el.data("tracking-now")) return;
    $el.data("tracking-now", true);

    let type = null;

    if ($el.is(".hero-call, .cta-button")) {
      type = "زر اتصال عادي";
    } else if ($el.is(".request-button")) {
      type = "زر واتس عادي";
    } else if ($el.is(".fab--call")) {
      type = "زر اتصال عائم";
    } else if ($el.is(".fab--wa")) {
      type = "زر واتس عائم";
    } else {
      const href = ($el.attr("href") || "").toLowerCase();
      const text = ($el.text() || "").trim();

      if (href.startsWith("tel:") || text.includes("اتصل")) {
        type = "زر اتصال عادي";
      } else if (href.includes("wa.me") || text.includes("واتس")) {
        type = "زر واتس عادي";
      }
    }

    if (type) {
      trackClick(type);
    }

    setTimeout(function () {
      $el.removeData("tracking-now");
    }, 1000);
  });
});