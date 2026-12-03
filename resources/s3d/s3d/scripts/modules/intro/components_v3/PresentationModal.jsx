import React, { useState, useCallback, useRef, useEffect } from "react";
import axios from "axios";
import * as yup from "yup";
import intlTelInput from "intl-tel-input";
import "intl-tel-input/build/css/intlTelInput.css";
import Cleave from "cleave.js";

const sendForm = async (data) => {
    const response = await axios.post("/api/v1/send-lead", data);
    return response.data;
};

/* ─── tiny helpers ─── */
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

const CalIcon = () => (
    <svg
        width="15"
        height="15"
        viewBox="0 0 24 24"
        fill="none"
        stroke="currentColor"
        strokeWidth="1.8"
    >
        <rect x="3" y="4" width="18" height="18" rx="2" />
        <path d="M16 2v4M8 2v4M3 10h18" />
        <path d="M8 14h.01M12 14h.01M16 14h.01M8 18h.01M12 18h.01" />
    </svg>
);

const ClockIcon = () => (
    <svg
        width="15"
        height="15"
        viewBox="0 0 24 24"
        fill="none"
        stroke="currentColor"
        strokeWidth="1.8"
    >
        <circle cx="12" cy="12" r="10" />
        <path d="M12 8v4l3 3" />
    </svg>
);

const PhoneIcon = () => (
    <svg
        width="16"
        height="16"
        viewBox="0 0 24 24"
        fill="none"
        stroke="currentColor"
        strokeWidth="1.8"
    >
        <path d="M22 16.92v3a2 2 0 01-2.18 2 19.79 19.79 0 01-8.63-3.07 19.5 19.5 0 01-6-6 19.79 19.79 0 01-3.07-8.67A2 2 0 014.11 2h3a2 2 0 012 1.72c.127.96.361 1.903.7 2.81a2 2 0 01-.45 2.11L8.09 9.91a16 16 0 006 6l1.27-1.27a2 2 0 012.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0122 16.92z" />
    </svg>
);

const MapPinIcon = () => (
    <svg
        width="14"
        height="14"
        viewBox="0 0 24 24"
        fill="none"
        stroke="currentColor"
        strokeWidth="1.5"
    >
        <path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7z" />
        <circle cx="12" cy="9" r="2.5" />
    </svg>
);

const UserPlusIcon = () => (
    <svg
        width="14"
        height="14"
        viewBox="0 0 24 24"
        fill="none"
        stroke="currentColor"
        strokeWidth="1.5"
    >
        <path d="M16 21v-2a4 4 0 00-4-4H6a4 4 0 00-4 4v2" />
        <circle cx="9" cy="7" r="4" />
        <path d="M19 8v6M22 11h-6" />
    </svg>
);

/* ─── ICS download helper ─── */
function buildICS({ title, startIso, durationMin, location, description }) {
    const pad = (n) => String(n).padStart(2, "0");
    const toIcsDate = (iso) => {
        const d = new Date(iso);
        return [
            d.getUTCFullYear(),
            pad(d.getUTCMonth() + 1),
            pad(d.getUTCDate()),
            "T",
            pad(d.getUTCHours()),
            pad(d.getUTCMinutes()),
            "00Z",
        ].join("");
    };
    const end = new Date(
        new Date(startIso).getTime() + durationMin * 60000,
    ).toISOString();
    const lines = [
        "BEGIN:VCALENDAR",
        "VERSION:2.0",
        "PRODID:-//3D Template America//EN",
        "BEGIN:VEVENT",
        `DTSTART:${toIcsDate(startIso)}`,
        `DTEND:${toIcsDate(end)}`,
        `SUMMARY:${title}`,
        `LOCATION:${location}`,
        `DESCRIPTION:${description}`,
        "END:VEVENT",
        "END:VCALENDAR",
    ];
    return lines.join("\r\n");
}

function downloadICS(icsString, filename) {
    const blob = new Blob([icsString], { type: "text/calendar;charset=utf-8" });
    const url = URL.createObjectURL(blob);
    const a = document.createElement("a");
    a.href = url;
    a.download = filename;
    a.click();
    URL.revokeObjectURL(url);
}

/* ─── next 7 calendar days ─── */
function getNext7Days() {
    const days = [];
    const now = new Date();
    const DAY_NAMES = ["SUN", "MON", "TUE", "WED", "THU", "FRI", "SAT"];
    const MON_NAMES = [
        "JAN",
        "FEB",
        "MAR",
        "APR",
        "MAY",
        "JUN",
        "JUL",
        "AUG",
        "SEP",
        "OCT",
        "NOV",
        "DEC",
    ];
    for (let i = 1; i <= 7; i++) {
        const d = new Date(now);
        d.setDate(now.getDate() + i);
        days.push({
            iso: d.toISOString().split("T")[0],
            day: DAY_NAMES[d.getDay()],
            num: d.getDate(),
            mon: MON_NAMES[d.getMonth()],
            label: `${DAY_NAMES[d.getDay()]} ${d.getDate()} ${MON_NAMES[d.getMonth()]}`,
        });
    }
    return days;
}

/* ─── field validation ─── */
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

/* ═══════════════════════════════════════════════════════
   Component
═══════════════════════════════════════════════════════ */
/**
 * @param {{
 *   isOpen:     boolean,
 *   onClose:    () => void,
 *   onOpenMap:  () => void,
 *   config: {
 *     projectTitle:    string,
 *     galleryAddress:  string,
 *     galleryNote:     string,
 *     phone:           string,
 *     phoneHref:       string,
 *     meetingTypes:    Array<{ id: string, label: string, description: string, imageSrc?: string }>,
 *     times:           string[],
 *     budgetOptions:   string[],
 *     timelineOptions: string[],
 *   }
 * }} props
 */
export function PresentationModal({
    isOpen,
    onClose,
    onOpenMap,
    config,
    onSuccess,
    i18n = { t: (k, d) => d || k }
}) {
    const {
        projectTitle = "Tula",
        galleryAddress = "7918 West Drive, North Bay Village, FL 33141",
        galleryNote = "Sales Gallery: 7918 West Drive, North Bay Village, FL 33141",
        phone = "305.763.8250",
        phoneHref = "tel:3057638250",
        meetingTypes = [],
        times = [
            "9:00 AM",
            "10:30 AM",
            "12:00 PM",
            "2:00 PM",
            "3:30 PM",
            "5:00 PM",
        ],
        budgetOptions = ["Under $2M", "$2M - $4M", "$4M - $7M", "$7M+"],
        timelineOptions = [
            "Ready to purchase now",
            "Within 3 months",
            "Within 6 months",
            "Just exploring",
        ],
        icsFileName = "presentation.ics",
    } = config || {};

    /* ── state ── */
    const [step, setStep] = useState(1);
    const [brokerAnswer, setBrokerAnswer] = useState("");
    const [brokerQ4, setBrokerQ4] = useState("");
    const [budget, setBudget] = useState("");
    const [timeline, setTimeline] = useState("");
    const [fullName, setFullName] = useState("");
    const [email, setEmail] = useState("");
    const [phone2, setPhone2] = useState("");
    const [mtype, setMtype] = useState(() => meetingTypes[0]?.id || "");
    const [mtypeDetail, setMtypeDetail] = useState(
        () => meetingTypes[0]?.mtype || meetingTypes[0]?.label || "",
    );
    const [selectedDate, setSelectedDate] = useState("");
    const [selectedTime, setSelectedTime] = useState("");
    const [guestVisible, setGuestVisible] = useState(false);
    const [guestName, setGuestName] = useState("");
    const [guestEmail, setGuestEmail] = useState("");
    const [guests, setGuests] = useState([]);
    const [errs, setErrs] = useState({});

    const isBroker = brokerAnswer === "I am a broker";
    const days = getNext7Days();

    const [sending, setSending] = useState(false);
    const [sendError, setSendError] = useState("");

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

    /* ── helpers ── */
    const clearErr = (key) =>
        setErrs((prev) => {
            const n = { ...prev };
            delete n[key];
            return n;
        });

    const addGuest = useCallback(() => {
        const name = guestName.trim();
        const email = guestEmail.trim();
        const newErrs = {};

        if (name.length < 2) newErrs.guestName = "Name is too short";
        if (!/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(email))
            newErrs.guestEmail = "Enter a valid email";

        if (Object.keys(newErrs).length) {
            setErrs((prev) => ({ ...prev, ...newErrs }));
            return;
        }

        setErrs((prev) => {
            const next = { ...prev };
            delete next.guestName;
            delete next.guestEmail;
            return next;
        });
        setGuests((prev) => [...prev, { name, email }]);
        setGuestName("");
        setGuestEmail("");
    }, [guestName, guestEmail]);

    const removeGuest = useCallback((idx) => {
        setGuests((prev) => prev.filter((_, i) => i !== idx));
    }, []);

    /* ── step 1 → step 2 ── */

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

        setPhone2(fullPhone);
        setErrs({});
        setStep(2);
    };

    /* ── step 2 confirm → step 3 ── */
    const confirmShowing = async () => {
        const e = {};

        if (!selectedDate) e.date = "Select a date";
        if (!selectedTime) e.time = "Select a time";

        if (guestVisible) {
            if (guestName.trim().length < 2) {
                e.guestName = "Name is too short";
            }

            if (!/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(guestEmail.trim())) {
                e.guestEmail = "Enter a valid email";
            }
        }

        if (Object.keys(e).length) {
            setErrs(e);
            return;
        }
        setErrs({});
        setSendError("");
        setSending(true);

        try {
            const formData = new FormData();
            formData.append("action", "app");
            formData.append("name", fullName);
            formData.append("email", email);
            formData.append("phone", phone2);
            formData.append("budget", budget);
            formData.append("timeline", timeline);
            formData.append("broker", brokerAnswer);
            formData.append("meeting_type", mtype);
            formData.append("date", selectedDate);
            formData.append("time", selectedTime);
            formData.append("guests", JSON.stringify(guests));

            const { error, code_error } = await sendForm(formData);

            if (error === 0) {
                setStep(3);
            } else {
                setSendError(
                    code_error || "Something went wrong. Please try again.",
                );
            }
        } catch (err) {
            setSendError("Connection error. Please try again.");
        } finally {
            setSending(false);
        }
    };

    /* ── ICS download ── */
    const addToCalendar = () => {
        if (!selectedDate || !selectedTime) return;
        const dateObj = new Date(selectedDate);
        const match = selectedTime.match(/(\d+):(\d+)\s*(AM|PM)/i);
        if (!match) return;
        let h = parseInt(match[1]);
        const m = parseInt(match[2]);
        const ampm = match[3].toUpperCase();
        if (ampm === "PM" && h !== 12) h += 12;
        if (ampm === "AM" && h === 12) h = 0;
        dateObj.setHours(h, m, 0, 0);
        const endObj = new Date(dateObj.getTime() + 60 * 60 * 1000);
        const toICS = (d) =>
            d
                .toISOString()
                .replace(/[-:]/g, "")
                .replace(/\.\d{3}/, "");
        const location =
            mtype === "in-person" ? galleryAddress : "Virtual Video Call";
        const ics = [
            "BEGIN:VCALENDAR",
            "VERSION:2.0",
            "PRODID:-//Tula//Presentation//EN",
            "BEGIN:VEVENT",
            "DTSTART:" + toICS(dateObj),
            "DTEND:" + toICS(endObj),
            `SUMMARY:Private Presentation — ${projectTitle}`,
            `DESCRIPTION:Your private presentation of ${projectTitle}.`,
            `LOCATION:${location}`,
            "STATUS:CONFIRMED",
            "END:VEVENT",
            "END:VCALENDAR",
        ].join("\r\n");
        const blob = new Blob([ics], { type: "text/calendar;charset=utf-8" });
        const url = URL.createObjectURL(blob);
        const a = document.createElement("a");
        a.href = url;
        a.download = icsFileName;
        a.click();
        URL.revokeObjectURL(url);
    };

    /* ── close + reset ── */
    const handleClose = () => {
        onClose();
        setTimeout(() => {
            setStep(1);
            setBrokerAnswer("");
            setBrokerQ4("");
            setBudget("");
            setTimeline("");
            setFullName("");
            setEmail("");
            setPhone2("");
            itiRef.current?.setNumber("");
            setMtype(meetingTypes[0]?.id || "");
            setMtypeDetail(
                meetingTypes[0]?.mtype || meetingTypes[0]?.label || "",
            );
            setSelectedDate("");
            setSelectedTime("");
            setGuestVisible(false);
            setGuestName("");
            setGuestEmail("");
            setGuests([]);
            setErrs({});
        }, 350);
    };

    const FieldError = ({ error }) =>
        error ? <p className="v3-pm-field-err">{error}</p> : null;

    if (!isOpen) return null;

    /* ── summary helpers ── */
    const activeMT = meetingTypes.find((m) => m.id === mtype);
    const sumDate = days.find((d) => d.iso === selectedDate);
    const sumMtypeLabel = activeMT
        ? `${activeMT.label} · ${activeMT.description}`
        : "";

    /* ── budget/timeline labels ── */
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

    /* ── render ── */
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
                {/* close button (absolute top-right) */}
                <button
                    className="v3-pm-close"
                    onClick={handleClose}
                    aria-label="Close"
                >
                    <CloseIcon />
                </button>

                {/* back button (shown on step 2 only) */}
                {step === 2 && (
                    <button className="v3-pm-back" onClick={() => setStep(1)}>
                        <svg
                            width="14"
                            height="14"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            strokeWidth="1.5"
                        >
                            <path d="M19 12H5M12 5l-7 7 7 7" />
                        </svg>{i18n.t("intro.pm_back", "Back")}</button>
                )}

                {/* title + subtitle */}
                {step < 3 && (
                    <>
                        <h2 className="v3-pm-title">{i18n.t("intro.pm_title", "Schedule a Private Presentation")}</h2>
                        <p className="v3-pm-sub">{i18n.t("intro.pm_sub", "In-person at our Sales Gallery or via video call.")}</p>
                    </>
                )}

                {/* step indicators */}
                {step < 3 && (
                    <div className="v3-pm-steps">
                        {[1, 2, 3].map((n, i) => (
                            <React.Fragment key={n}>
                                <div
                                    className={`v3-step-dot${step === n ? " v3-step-dot--active" : ""}${step > n ? " v3-step-dot--done" : ""}`}
                                >
                                    {n}
                                </div>
                                {i < 2 && <div className="v3-pm-step-line" />}
                            </React.Fragment>
                        ))}
                    </div>
                )}

                {/* ═══ STEP 1 ═══ */}
                {step === 1 && (
                    <div className="v3-pm-page">
                        <div className="v3-section-label">{i18n.t("intro.pm_section_questions", "A Few Quick Questions")}</div>
                        <p className="v3-pm-hint">
                            {i18n.t(
                                "intro.pm_section_questions_hint",
                                "Help us tailor your presentation to what matters most to you.",
                            )}
                        </p>

                        {/* broker question */}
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
                                <option value="I am a broker">
                                    {i18n.t("intro.pm_broker_am_broker", "I am a broker")}
                                </option>
                            </select>
                        </div>

                        {/* broker follow-up */}
                        {isBroker && (
                            <div className="v3-pm-field">
                                <label className="v3-pm-label">
                                    {i18n.t("intro.pm_broker_q2", "Do you have an interested client? ")}
                                    <span>*</span>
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
                                    <option>
                                        {i18n.t("intro.pm_broker_active_client", "Yes, I have an active client")}
                                    </option>
                                    <option>
                                        {i18n.t("intro.pm_broker_exploring", "Exploring on behalf of a client")}
                                    </option>
                                    <option>{i18n.t("intro.pm_broker_previewing", "Just previewing the project")}</option>
                                </select>
                            </div>
                        )}

                        {/* budget */}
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

                        {/* timeline */}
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

                        <div className="v3-pm-next-wrap">
                            <button
                                className="v3-pm-btn-primary"
                                onClick={goNext}
                            >{i18n.t("intro.pm_next", "Next")}</button>
                        </div>
                    </div>
                )}

                {/* ═══ STEP 2 ═══ */}
                {step === 2 && (
                    <div className="v3-pm-page">
                        <div className="v3-section-label">{i18n.t("intro.pm_showing_type", "Showing Type")}</div>
                        <div className="v3-mtype-grid">
                            {meetingTypes.map((mt) => (
                                <button
                                    key={mt.id}
                                    className={`v3-mtype${mtype === mt.id ? " v3-mtype--selected" : ""}`}
                                    onClick={() => {
                                        setMtype(mt.id);
                                        setMtypeDetail(mt.mtype || mt.label);
                                    }}
                                >
                                    <div className="v3-mtype__icon">
                                        {mt.imageSrc ? (
                                            <img
                                                src={mt.imageSrc}
                                                alt={mt.label}
                                                style={{
                                                    width: "100%",
                                                    height: "100%",
                                                    objectFit: "cover",
                                                }}
                                            />
                                        ) : (
                                            <span>{mt.label.charAt(0)}</span>
                                        )}
                                    </div>
                                    <div className="v3-mtype__name">
                                        {mt.label}
                                    </div>
                                    <div className="v3-mtype__detail">
                                        {mt.description}
                                    </div>
                                </button>
                            ))}
                        </div>

                        <p className="v3-pm-gallery-note">{galleryNote}</p>
                        <button className="v3-pm-map-btn" onClick={onOpenMap}>
                            <MapPinIcon />{i18n.t("intro.pm_view_map", "View on Map")}</button>

                        <div className="v3-pm-rule" />

                        <div className="v3-section-label">{i18n.t("intro.pm_select_date", "Select a Date")}</div>
                        <div
                            className={`v3-date-grid${errs.date ? " v3-date-grid--error" : ""}`}
                        >
                            {days.map((d) => (
                                <button
                                    key={d.iso}
                                    className={`v3-date${selectedDate === d.iso ? " v3-date--selected" : ""}`}
                                    onClick={() => {
                                        setSelectedDate(d.iso);
                                        clearErr("date");
                                    }}
                                >
                                    <span className="v3-date__day">
                                        {d.day}
                                    </span>
                                    <span className="v3-date__num">
                                        {d.num}
                                    </span>
                                    <span className="v3-date__mon">
                                        {d.mon}
                                    </span>
                                </button>
                            ))}
                        </div>
                        {/* {errs.date && (
                            <p className="v3-pm-field-err">{errs.date}</p>
                        )} */}

                        <div className="v3-pm-rule" />

                        <div className="v3-section-label">{i18n.t("intro.pm_select_time", "Select a Time")}</div>
                        <div
                            className={`v3-time-grid${errs.time ? " v3-time-grid--error" : ""}`}
                        >
                            {times.map((t) => (
                                <button
                                    key={t}
                                    className={`v3-time${selectedTime === t ? " v3-time--selected" : ""}`}
                                    onClick={() => {
                                        setSelectedTime(t);
                                        clearErr("time");
                                    }}
                                >
                                    {t}
                                </button>
                            ))}
                        </div>
                        {/* {errs.time && (
                            <p className="v3-pm-field-err">{errs.time}</p>
                        )} */}

                        <div className="v3-pm-rule" />

                        {/* guest section */}
                        <div className="v3-pm-guest-section">
                            {!guestVisible && (
                                <button
                                    type="button"
                                    className="v3-pm-guest-btn"
                                    onClick={() => setGuestVisible(true)}
                                >
                                    <UserPlusIcon />{i18n.t("intro.pm_add_guest", "Add a Guest")}</button>
                            )}
                            {guestVisible && (
                                <div className="v3-pm-guest-fields">
                                    {guests.length > 0 && (
                                        <div className="v3-pm-guest-list">
                                            {guests.map((g, i) => (
                                                <div
                                                    key={i}
                                                    className="v3-pm-guest-item"
                                                >
                                                    <div>
                                                        <span className="v3-pm-guest-name">
                                                            {g.name}
                                                        </span>
                                                        {g.email && (
                                                            <span className="v3-pm-guest-email">
                                                                {g.email}
                                                            </span>
                                                        )}
                                                    </div>
                                                    <button
                                                        onClick={() =>
                                                            removeGuest(i)
                                                        }
                                                        aria-label="Remove"
                                                    >
                                                        ✕
                                                    </button>
                                                </div>
                                            ))}
                                        </div>
                                    )}

                                    <div className="v3-pm-guest-inputs">
                                        <div className="form-input">
                                            <input
                                                className={`v3-input${errs.guestName ? " v3-input--error" : ""}`}
                                                type="text"
                                                placeholder={i18n.t("intro.pm_guest_name", "Guest Name")}
                                                value={guestName}
                                                onChange={(e) => {
                                                    setGuestName(
                                                        e.target.value,
                                                    );
                                                    clearErr("guestName");
                                                }}
                                            />
                                            <FieldError
                                                error={errs.guestName}
                                            />
                                        </div>
                                        <div className="form-input">
                                            <input
                                                className={`v3-input${errs.guestEmail ? " v3-input--error" : ""}`}
                                                type="email"
                                                placeholder={i18n.t("intro.pm_guest_email", "Guest Email")}
                                                value={guestEmail}
                                                onChange={(e) => {
                                                    setGuestEmail(
                                                        e.target.value,
                                                    );
                                                    clearErr("guestEmail");
                                                }}
                                            />
                                            <FieldError
                                                error={errs.guestEmail}
                                            />
                                        </div>
                                    </div>
                                    <button
                                        type="button"
                                        className="v3-pm-add-btn"
                                        onClick={addGuest}
                                    >{i18n.t("intro.pm_add_btn", "+ Add")}</button>
                                </div>
                            )}
                        </div>

                        {/* <div style={{ marginTop: 18 }}>
              <button className="v3-pm-book-btn" onClick={confirmShowing}>{i18n.t("intro.pm_confirm_btn", "Confirm Your Presentation")}</button>
            </div> */}
                        <div style={{ marginTop: 18 }}>
                            {sendError && (
                                <p className="v3-pm-field-err">{sendError}</p>
                            )}
                            <button
                                className="v3-pm-book-btn"
                                onClick={confirmShowing}
                                disabled={sending}
                            >
                                {sending ? i18n.t("intro.pm_sending", "Sending...") : i18n.t("intro.pm_confirm_btn", "Confirm Your Presentation")}
                            </button>
                        </div>
                    </div>
                )}

                {/* ═══ STEP 3 ═══ */}
                {step === 3 && (
                    <div className="v3-pm-page v3-pm-page--confirm">
                        <div className="v3-pm-confirm-top">
                            <div className="v3-pm-checkmark">✓</div>
                            <h3>{i18n.t("intro.pm_confirmed_title", "You're Confirmed")}</h3>
                            <p>{i18n.t("intro.pm_confirmed_line1", "Your private presentation has been scheduled.")}<br />{i18n.t("intro.pm_confirmed_line2", "Check your inbox for confirmation details.")}</p>
                        </div>

                        <div className="v3-pm-sum-box">
                            <div
                                className="v3-section-label"
                                style={{ marginBottom: 12 }}
                            >{i18n.t("intro.pm_sum_title", "Presentation Summary")}</div>
                            <div className="v3-pm-sum-grid">
                                <div className="v3-pm-sum-item">
                                    <div className="v3-pm-sum-label">{i18n.t("intro.pm_showing_type", "Showing Type")}</div>
                                    <div className="v3-pm-sum-value">
                                        {sumMtypeLabel}
                                    </div>
                                </div>
                                <div className="v3-pm-sum-item">
                                    <div className="v3-pm-sum-label">{i18n.t("intro.pm_sum_date", "Date")}</div>
                                    <div className="v3-pm-sum-value">
                                        {sumDate
                                            ? `${sumDate.day}, ${sumDate.mon} ${sumDate.num}`
                                            : selectedDate}
                                    </div>
                                </div>
                                <div className="v3-pm-sum-item">
                                    <div className="v3-pm-sum-label">{i18n.t("intro.pm_sum_time", "Time")}</div>
                                    <div className="v3-pm-sum-value">
                                        {selectedTime}
                                    </div>
                                </div>
                            </div>
                        </div>

                        <p className="v3-pm-confirm-fine">
                            {i18n.t(
                                "intro.pm_confirm_fine",
                                "A confirmation will be sent to your email. A specialist will reach out 24 hours before your presentation.",
                            )}
                        </p>

                        <div className="v3-pm-page-actions">
                            <button
                                className="v3-pm-cal-btn"
                                onClick={addToCalendar}
                            >
                                <CalIcon />{i18n.t("intro.pm_add_calendar", "Add to Calendar")}</button>
                            <button
                                className="v3-pm-explore-btn"
                                onClick={handleClose}
                            >
                                <ClockIcon />{i18n.t("intro.pm_keep_exploring", "Keep Exploring")}</button>
                        </div>

                        <div className="v3-pm-call-section">
                            <p>{i18n.t("intro.pm_talk_now", "Looking to talk with an agent now?")}</p>
                            <a href={phoneHref} className="v3-pm-call-link">
                                <PhoneIcon /> {phone}
                            </a>
                        </div>
                    </div>
                )}
            </div>
        </div>
    );
}
