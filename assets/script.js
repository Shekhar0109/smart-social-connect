/* =====================================
   Smart Social Connect BUTTON SCRIPT (v1.8)
===================================== */

document.addEventListener("DOMContentLoaded", function () {

    if (typeof swbData === "undefined") return;

    const PHONE_NUMBER = swbData.phone || "";
    const AJAX_URL = swbData.ajaxurl || "";
    const IS_ONLINE = swbData.isOnline === "1";
    const AUTO_ENABLED = swbData.autoEnabled === "1";
    const AUTO_MESSAGE = swbData.autoMessage || "";

    const whatsappButton = document.getElementById("whatsappButton");
    const chatBox = document.getElementById("chatBox");
    const closeBtn = document.getElementById("closeBtn");
    const messageInput = document.getElementById("messageInput");
    const sendBtn = document.getElementById("sendBtn");
    const faqButtons = document.querySelectorAll(".faq-btn");

    if (!whatsappButton || !chatBox) return;

    let isOpen = false;

    /* =====================================
       ANALYTICS TRACKING
    ===================================== */
    function trackEvent(type) {
        if (!AJAX_URL) return;

        fetch(AJAX_URL, {
            method: "POST",
            headers: {
                "Content-Type": "application/x-www-form-urlencoded",
            },
            body: "action=swb_track_event&type=" + type
        }).catch(() => { });
    }

    /* =====================================
       TOGGLE CHAT
    ===================================== */
    function toggleChatBox() {
        isOpen = !isOpen;
        chatBox.classList.toggle("open", isOpen);

        if (isOpen) {
            trackEvent("open");
        }
    }

    /* =====================================
       BUILD FINAL MESSAGE (v1.8 FEATURE)
    ===================================== */
    function buildFinalMessage(userMessage) {

        let finalMessage = userMessage || "";

        if (AUTO_ENABLED && AUTO_MESSAGE) {

            if (userMessage && userMessage.length > 0) {
                finalMessage = AUTO_MESSAGE + "\n\n" + userMessage;
            } else {
                finalMessage = AUTO_MESSAGE;
            }
        }

        return finalMessage;
    }

    /* =====================================
       OPEN WHATSAPP (Protected)
    ===================================== */
    function openWhatsApp(message, type = "click") {

        if (!IS_ONLINE) {
            alert("We are currently offline. Please try during business hours.");
            return;
        }

        if (!PHONE_NUMBER) {
            alert("WhatsApp number not configured.");
            return;
        }

        const finalMessage = buildFinalMessage(message);
        const encodedMessage = encodeURIComponent(finalMessage);
        const whatsappUrl = `https://wa.me/${PHONE_NUMBER}?text=${encodedMessage}`;

        trackEvent(type);
        window.open(whatsappUrl, "_blank");
    }

    /* =====================================
       SEND BUTTON STATE
    ===================================== */
    function updateSendButton() {
        if (!messageInput || !sendBtn) return;

        const hasText = messageInput.value.trim().length > 0;
        sendBtn.disabled = !hasText || !IS_ONLINE;
    }

    /* =====================================
       OFFLINE UI LOCK
    ===================================== */
    if (!IS_ONLINE) {

        if (messageInput) {
            messageInput.disabled = true;
            messageInput.placeholder = "Currently offline";
        }

        if (sendBtn) {
            sendBtn.disabled = true;
        }

        faqButtons.forEach(function (btn) {
            btn.disabled = true;
            btn.classList.add("disabled");
            btn.title = "Currently offline";
        });
    }

    /* =====================================
       EVENT LISTENERS
    ===================================== */

    whatsappButton.addEventListener("click", toggleChatBox);

    if (closeBtn) {
        closeBtn.addEventListener("click", toggleChatBox);
    }

    if (messageInput) {
        messageInput.addEventListener("input", updateSendButton);
    }

    if (sendBtn && messageInput) {
        sendBtn.addEventListener("click", function () {
            const message = messageInput.value.trim();
            if (message) {
                openWhatsApp(message, "click");
                messageInput.value = "";
                updateSendButton();
            }
        });
    }

    faqButtons.forEach(function (btn) {
        btn.addEventListener("click", function () {
            const message = btn.getAttribute("data-message");
            if (message) {
                openWhatsApp(message, "faq");
            }
        });
    });

});