// تعريف الدوال أو العمليات الخاصة بالموقع

// مثال على تهيئة عنصر Bootstrap
document.addEventListener("DOMContentLoaded", function () {
    // التحقق إذا كانت المكتبة jQuery متوفرة
    if (typeof $ !== "undefined") {
        // تطبيق بعض التأثيرات على العناصر عند تحميل الصفحة
        $(".example-class").fadeIn(500);

        // إضافة حدث عند النقر
        $(".btn-action").on("click", function () {
            alert("تم النقر على الزر!");
        });
    } else {
        console.error("jQuery غير محمل. يرجى التحقق من مكتبات Bootstrap.");
    }

    // أي عمليات تخص Bootstrap يمكن إضافتها هنا
    console.log("تم تحميل الصفحة بنجاح.");
});

// إعدادات خاصة بعناصر التفاعلية
(function () {
    // مثال: تغيير لون عنصر عند تمرير الماوس عليه
    let element = document.querySelector(".hover-target");
    if (element) {
        element.addEventListener("mouseover", function () {
            this.style.color = "red";
        });

        element.addEventListener("mouseout", function () {
            this.style.color = "";
        });
    }

    // إضافة عنصر جديد إلى صفحة HTML
    let newElement = document.createElement("div");
    newElement.textContent = "هذا العنصر تمت إضافته ديناميكيًا بواسطة JavaScript.";
    newElement.classList.add("dynamic-element");

    document.body.appendChild(newElement);
})();

// يمكن إضافة أي دوال أو أكواد إضافية هنا
console.log("تم إعداد ملف JavaScript الخارجي بنجاح.");


// استيراد مكتبة Turbo
import { Turbo } from "https://cdn.skypack.dev/@hotwired/turbo";

// تفعيل Turbo
Turbo.start();

// التحقق من عمل Turbo بشكل صحيح
document.addEventListener("turbo:load", () => {
    console.log("تم تحميل الصفحة باستخدام Turbo.");

    // أي أكواد إضافية ترغب بتطبيقها عند تغيير الصفحة عبر Turbo
    const dynamicElement = document.querySelector(".dynamic-element");
    if (dynamicElement) {
        dynamicElement.style.backgroundColor = "yellow";
    }
});

// منع Turbo في عناصر معينة (مثال: تحميل الروابط بالطريقة التقليدية)
document.querySelectorAll("a[data-turbo='false']").forEach(link => {
    link.addEventListener("click", event => {
        console.log("تم تعطيل Turbo لهذا الرابط.");
    });
});
