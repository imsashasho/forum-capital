import React, { useState, useRef, useEffect } from "react";
import axios from "axios";
import * as yup from "yup";
import intlTelInput from "intl-tel-input";
import "intl-tel-input/build/css/intlTelInput.css";
import Cleave from "cleave.js";
import getConfig from "../../../../../s3d2/scripts/getConfig";
import { get } from "lodash";

const sendForm = async (data) => {
    const response = await axios.post("/api/v1/send-lead", data);
    return response.data;
};

const CloseIcon = () => (
    <svg
        width="22"
        height="22"
        viewBox="0 0 24 24"
        fill="none"
        stroke="currentColor"
        strokeWidth="2"
    >
        <line x1="18" y1="6" x2="6" y2="18" />
        <line x1="6" y1="6" x2="18" y2="18" />
    </svg>
);

const schema = yup.object({
    brokerAnswer: yup.string().required("Required"),

    brokerQ4: yup.string().when("brokerAnswer", {
        is: "I am a broker",
        then: (s) => s.required("Required"),
        otherwise: (s) => s.notRequired(),
    }),

    budget: yup.string().required("Required"),
    timeline: yup.string().required("Required"),

    fullName: yup
        .string()
        .trim()
        .required("Required")
        .min(2, "Name is too short"),

    email: yup
        .string()
        .required("Required")
        .test("email-validation", "Enter a valid email", (value) => {
            if (!value) return false;
            return /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(value);
        }),

    phone: yup
        .string()
        .required("Required")
        .test(
            "phone-validation",
            "Phone must be at least 10 digits",
            (value) => {
                if (!value) return false;
                return value.replace(/\D/g, "").length >= 10;
            },
        ),
});

const settingsConfig = getConfig();
const pdfLink = get(settingsConfig, "menu_brochure_link");

export function PdfModal({ isOpen, onClose, config, onSuccess, i18n = { t: (k, d) => d || k } }) {
    const {
        phone = "305.763.8250",
        phoneHref = "tel:3057638250",
        budgetOptions = ["Under $2M", "$2M - $4M", "$4M - $7M", "$7M+"],
        timelineOptions = [
            "Ready to purchase now",
            "Within 3 months",
            "Within 6 months",
            "Just exploring",
        ],
    } = config || {};

    const [brokerAnswer, setBrokerAnswer] = useState("");
    const [brokerQ4, setBrokerQ4] = useState("");
    const [budget, setBudget] = useState("");
    const [timeline, setTimeline] = useState("");
    const [fullName, setFullName] = useState("");
    const [email, setEmail] = useState("");
    const [phone2, setPhone2] = useState("");
    const [errs, setErrs] = useState({});
    const [sending, setSending] = useState(false);
    const [sendError, setSendError] = useState("");

    const isBroker = brokerAnswer === "I am a broker";

    const clearErr = (key) =>
        setErrs((prev) => {
            const n = { ...prev };
            delete n[key];
            return n;
        });

    const phoneRef = useRef(null);
    const itiRef = useRef(null);

    useEffect(() => {
        if (!isOpen || !phoneRef.current) return;
        if (itiRef.current) return;

        itiRef.current = intlTelInput(phoneRef.current, {
            preferredCountries: ["us"],
            initialCountry: "us",
            autoPlaceholder: "off",
            separateDialCode: true,
        });

        let cleave = new Cleave(phoneRef.current, {
            numericOnly: true,
            blocks: [3, 3, 4],
            delimiters: [" ", " "],
        });

        phoneRef.current.addEventListener("countrychange", () => {
            const { dialCode, iso2 } = itiRef.current.getSelectedCountryData();
            const maskPart = iso2 === "ua" ? 2 : 3;

            cleave.destroy();
            phoneRef.current.value = "";
            cleave = new Cleave(phoneRef.current, {
                numericOnly: true,
                blocks: [maskPart, 3, 2, 2],
                delimiters: [" ", " ", " "],
            });
        });

        return () => {
            cleave.destroy();
            itiRef.current?.destroy();
            itiRef.current = null;
        };
    }, [isOpen]);

    const budgetLabel = isBroker
        ? i18n.t("intro.pm_budget_client", "What is your client's budget range?")
        : i18n.t("intro.pm_budget_personal", "What is your budget range?");
    const timelineLabel = isBroker
        ? i18n.t("intro.pm_timeline_client", "What is your client's purchase timeline?")
        : i18n.t("intro.pm_timeline_personal", "What is your purchase timeline?");
    const budgetOpts = isBroker
        ? [...budgetOptions, i18n.t("intro.pm_budget_not_determined", "Not yet determined")]
        : budgetOptions;
    const timelineOpts = isBroker
        ? [
              i18n.t("intro.pm_timeline_client_ready", "Client ready to purchase now"),
              i18n.t("intro.pm_timeline_3m", "Within 3 months"),
              i18n.t("intro.pm_timeline_6m", "Within 6 months"),
              i18n.t("intro.pm_timeline_exploratory", "Exploratory stage"),
          ]
        : timelineOptions;

    const goNext = async () => {
        const dialCode =
            itiRef.current?.getSelectedCountryData()?.dialCode ?? "";
        const rawPhone = phoneRef.current?.value?.replace(/\D/g, "") ?? "";
        const fullPhone = `+${dialCode}${rawPhone}`;

        try {
            await schema.validate(
                {
                    brokerAnswer,
                    brokerQ4,
                    budget,
                    timeline,
                    fullName,
                    email,
                    phone: fullPhone,
                },
                { abortEarly: false },
            );
        } catch (validationError) {
            const newErrs = validationError.inner.reduce((acc, err) => {
                if (!acc[err.path]) acc[err.path] = err.message;
                return acc;
            }, {});
            setErrs(newErrs);
            return;
        }

        setErrs({});
        setSendError("");

        setSending(true);
        const pdfWindow = window.open("", "_blank");

        try {
            const formData = new FormData();
            formData.append("action", "app");
            formData.append("name", fullName);
            formData.append("email", email);
            formData.append("phone", fullPhone);
            formData.append("budget", budget);
            formData.append("timeline", timeline);
            formData.append("broker", brokerAnswer);
            await sendForm(formData);
            pdfWindow.location.href = pdfLink;
            onSuccess?.();
        } catch (err) {
            setSendError("Connection error. Please try again.");
        } finally {
            setSending(false);
        }
    };

    const handleClose = () => {
        onClose();
        setTimeout(() => {
            setBrokerAnswer("");
            setBrokerQ4("");
            setBudget("");
            setTimeline("");
            setFullName("");
            setEmail("");
            itiRef.current?.setNumber("");
            setErrs({});
            setSendError("");
        }, 350);
    };

    const FieldError = ({ error }) =>
        error ? <p className="v3-pm-field-err">{error}</p> : null;

    if (!isOpen) return null;

    return (
        <div
            className="v3-modal-backdrop v3-modal-backdrop--open"
            onClick={(e) => {
                if (e.target === e.currentTarget) handleClose();
            }}
            role="dialog"
            aria-modal="true"
        >
            <div className="v3-presentation-modal">
                <button
                    className="v3-pm-close"
                    onClick={handleClose}
                    aria-label="Close"
                >
                    <CloseIcon />
                </button>

                <h2 className="v3-pm-title">{i18n.t("intro.pm_leave_details", "Leave your details")}</h2>
                <p className="v3-pm-sub">{i18n.t("intro.pm_leave_details_sub", "Leave your personal details to get the Fact sheet")}</p>

                <div className="v3-pm-page">
                    <div className="v3-section-label">{i18n.t("intro.pm_section_questions", "A Few Quick Questions")}</div>
                    <p className="v3-pm-hint">
                        {i18n.t(
                            "intro.pm_section_questions_hint",
                            "Help us tailor your presentation to what matters most to you.",
                        )}
                    </p>

                    <div className="v3-pm-field">
                        <label className="v3-pm-label">{i18n.t("intro.pm_broker_q1", "Are you working with a broker? ")}<span>*</span>
                        </label>
                        <select
                            className={`v3-input${errs.brokerAnswer ? " v3-input--error" : ""}`}
                            value={brokerAnswer}
                            onChange={(e) => {
                                setBrokerAnswer(e.target.value);
                                setBrokerQ4("");
                                setBudget("");
                                setTimeline("");
                                clearErr("brokerAnswer");
                            }}
                        >
                            <option value="" disabled>
                                {i18n.t("intro.pm_select_option", "Select an option")}
                            </option>
                            <option value="Yes">{i18n.t("intro.pm_broker_yes", "Yes")}</option>
                            <option value="No">{i18n.t("intro.pm_broker_no", "No")}</option>
                            <option value="I am a broker">{i18n.t("intro.pm_broker_am_broker", "I am a broker")}</option>
                        </select>
                    </div>

                    {isBroker && (
                        <div className="v3-pm-field">
                            <label className="v3-pm-label">{i18n.t("intro.pm_broker_q2", "Do you have an interested client? ")}<span>*</span>
                            </label>
                            <select
                                className={`v3-input${errs.brokerQ4 ? " v3-input--error" : ""}`}
                                value={brokerQ4}
                                onChange={(e) => {
                                    setBrokerQ4(e.target.value);
                                    clearErr("brokerQ4");
                                }}
                            >
                                <option value="" disabled>
                                    {i18n.t("intro.pm_select_option", "Select an option")}
                                </option>
                                <option>{i18n.t("intro.pm_broker_active_client", "Yes, I have an active client")}</option>
                                <option>{i18n.t("intro.pm_broker_exploring", "Exploring on behalf of a client")}</option>
                                <option>{i18n.t("intro.pm_broker_previewing", "Just previewing the project")}</option>
                            </select>
                        </div>
                    )}

                    <div className="v3-pm-field">
                        <label className="v3-pm-label">
                            {budgetLabel} <span>*</span>
                        </label>
                        <select
                            className={`v3-input${errs.budget ? " v3-input--error" : ""}`}
                            value={budget}
                            onChange={(e) => {
                                setBudget(e.target.value);
                                clearErr("budget");
                            }}
                        >
                            <option value="" disabled>
                                {i18n.t("intro.pm_select_option", "Select an option")}
                            </option>
                            {budgetOpts.map((o) => (
                                <option key={o} value={o}>
                                    {o}
                                </option>
                            ))}
                        </select>
                    </div>

                    <div className="v3-pm-field">
                        <label className="v3-pm-label">
                            {timelineLabel} <span>*</span>
                        </label>
                        <select
                            className={`v3-input${errs.timeline ? " v3-input--error" : ""}`}
                            value={timeline}
                            onChange={(e) => {
                                setTimeline(e.target.value);
                                clearErr("timeline");
                            }}
                        >
                            <option value="" disabled>
                                {i18n.t("intro.pm_select_option", "Select an option")}
                            </option>
                            {timelineOpts.map((o) => (
                                <option key={o} value={o}>
                                    {o}
                                </option>
                            ))}
                        </select>
                    </div>

                    <div className="v3-pm-rule" />
                    <div className="v3-section-label">{i18n.t("intro.pm_section_details", "Your Details")}</div>

                    <div className="form-input-block">
                        <div className="form-input">
                            <input
                                className={`v3-input${errs.fullName ? " v3-input--error" : ""}`}
                                type="text"
                                placeholder={i18n.t("intro.pm_full_name", "Full Name *")}
                                value={fullName}
                                onChange={(e) => {
                                    setFullName(e.target.value);
                                    clearErr("fullName");
                                }}
                            />
                            <FieldError error={errs.fullName} />
                        </div>

                        <div className="form-input">
                            <input
                                className={`v3-input${errs.email ? " v3-input--error" : ""}`}
                                type="email"
                                placeholder={i18n.t("intro.pm_email", "Email Address *")}
                                value={email}
                                onChange={(e) => {
                                    setEmail(e.target.value);
                                    clearErr("email");
                                }}
                            />
                            <FieldError error={errs.email} />
                        </div>

                        <div className="form-input">
                            <input
                                ref={phoneRef}
                                className={`v3-input${errs.phone ? " v3-input--error" : ""}`}
                                type="tel"
                                placeholder={i18n.t("intro.pm_phone", "Phone Number *")}
                                onChange={() => clearErr("phone")}
                            />
                            <FieldError error={errs.phone} />
                        </div>
                    </div>

                    {sendError && (
                        <p className="v3-pm-field-err">{sendError}</p>
                    )}

                    <div className="v3-pm-next-wrap">
                        <button
                            className="v3-pm-btn-primary"
                            onClick={goNext}
                            disabled={sending}
                        >
                            {sending ? i18n.t("intro.pm_sending", "Sending...") : i18n.t("intro.pm_submit", "Submit")}
                        </button>
                    </div>
                </div>
            </div>
        </div>
    );
}
