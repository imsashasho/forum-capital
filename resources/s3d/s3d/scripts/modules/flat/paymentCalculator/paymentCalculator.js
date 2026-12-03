import ionRangeSlider from 'ion-rangeslider';
import $ from 'jquery';
import getConfig from '../../../../../s3d2/scripts/getConfig';


export function paymentCalculatorBlock(i18n, flat) {
  setTimeout(() => {
    // Only init if we find the container
    const container = document.querySelector(`.js-payment-calculator-${flat.id}`);
    if (container && !container.classList.contains('is-initialized')) {
      container.classList.add('is-initialized');
      new PaymentCalculator({
        container: container,
        i18n: i18n,
        price: flat.price,
        currency_label: i18n?.t?.('currency_label') || '$'
      }).init();
    }
  }, 0);

  return `<div class="js-payment-calculator-${flat.id}"></div>`;
}

class PaymentCalculator {
  constructor(props) {
    this.container = props.container;
    this.i18n = props.i18n || { t: (key) => key }; // Fallback if no i18n
    this.basePrice = parseFloat(props.price) || 0;
    this.currency_label = props.currency_label || '$';
    
    // Retrieve external config from settings.json or defaults
    const appConfig = getConfig();
    const configData = appConfig.paymentCalculator || {};
    
    // Fallbacks if not present in settings.json
    this.config = {
      addons: configData.addons || [
        { id: 'parking', name: 'Parking Space', desc: 'Covered garage parking', price: 35000, checked: false },
        { id: 'storage', name: 'Storage Unit', desc: 'Private storage space', price: 15000, checked: false },
        { id: 'smartHome', name: 'Smart Home Package', desc: 'Home automation system', price: 6000, checked: false }
      ],
      incentives: configData.incentives || [
        { id: 'earlyBuyer', name: 'Early Buyer Discount', desc: '2% of Unit Price applied', percent: 2, checked: false },
        { id: 'foreignBuyer', name: 'Foreign Buyer Credit', desc: '0.5% credit applied', percent: 0.5, checked: false }
      ],
      closingCosts: configData.closingCosts || {
        docStampsPercent: 0.7,
        titleInsurancePercent: 0.75,
        hoaCapitalContribution: 450,
        recordingFees: 200
      },
      ownershipCosts: configData.ownershipCosts || {
        propertyTaxPercent: 1.2,
        hoaFeesAnnual: 1800,
        insuranceAnnual: 1200
      },
      mortgage: configData.mortgage || {
        downPaymentPercent: 20,
        downPaymentMin: 5,
        downPaymentMax: 90,
        interestRate: 6.5,
        interestRateMin: 3,
        interestRateMax: 12, // assuming step is 0.1
        loanTerm: 30,
        loanTermMin: 10,
        loanTermMax: 30
      },
      timeline: configData.timeline || {
        reservationDeposit: 25000,
        contractPercent: 20,
        groundbreakingPercent: 10,
        topOffPercent: 10,
        closingPercent: 60
      },
      contacts: configData.contacts || {
        phone: '+1 (305) 123-4567'
      }
    };

    // State
    this.state = {
      totalPrice: this.basePrice,
      totalClosingCosts: 0,
      totalAnnualCosts: 0,
      loanAmount: 0,
      monthlyPayment: 0,
      monthlyMortgage: 0, // Principal & Interest
      monthlyPropertyTax: 0,
      monthlyHOA: 0,
      monthlyInsurance: 0
    };
  }

  init() {
    this.container.innerHTML = this.template();
    this.initRanges();
    this.initEvents();
    this.calculate();
  }

  formatCurrency(value) {
    if (isNaN(value)) return 0;
    return Math.round(value).toString().replace(/\B(?=(\d{3})+(?!\d))/g, ',');
  }

  initRanges() {
    $(this.container).find('[data-calc-slider="downPayment"]').ionRangeSlider({
      skin: 'flat',
      min: this.config.mortgage.downPaymentMin,
      max: this.config.mortgage.downPaymentMax,
      from: this.config.mortgage.downPaymentPercent,
      postfix: '%',
      hide_min_max: false,
      hide_from_to: true,
      onChange: (data) => {
        this.config.mortgage.downPaymentPercent = data.from;
        this.calculate();
      }
    });

    $(this.container).find('[data-calc-slider="interestRate"]').ionRangeSlider({
      skin: 'flat',
      min: this.config.mortgage.interestRateMin,
      max: this.config.mortgage.interestRateMax,
      from: this.config.mortgage.interestRate,
      step: 0.1,
      postfix: '%',
      hide_min_max: false,
      hide_from_to: true,
      onChange: (data) => {
        this.config.mortgage.interestRate = data.from;
        this.calculate();
      }
    });

    $(this.container).find('[data-calc-slider="loanTerm"]').ionRangeSlider({
      skin: 'flat',
      min: this.config.mortgage.loanTermMin,
      max: this.config.mortgage.loanTermMax,
      from: this.config.mortgage.loanTerm,
      postfix: ' yrs',
      hide_min_max: false,
      hide_from_to: true,
      onChange: (data) => {
        this.config.mortgage.loanTerm = data.from;
        this.calculate();
      }
    });
  }

  initEvents() {
    // Handle accordion toggles
    const accordionTriggers = this.container.querySelectorAll('.payment-calculator__accordion-trigger');
    accordionTriggers.forEach(trigger => {
      trigger.addEventListener('click', (e) => {
        e.preventDefault();
        const section = trigger.closest('.payment-calculator__section');
        if (section) {
          section.classList.toggle('is-open');
        }
      });
    });

    const toggles = this.container.querySelectorAll('[data-calc-toggle]');
    toggles.forEach(toggle => {
      toggle.addEventListener('change', (e) => {
        const id = e.target.dataset.id;
        const type = e.target.dataset.type;
        
        if (type === 'addon') {
          const addon = this.config.addons.find(a => a.id === id);
          if (addon) addon.checked = e.target.checked;
        } else if (type === 'incentive') {
          const incentive = this.config.incentives.find(i => i.id === id);
          if (incentive) incentive.checked = e.target.checked;
        }
        
        this.calculate();
      });
    });
  }

  calculate() {
    // 1. Calculate Total Purchase Price
    let addonsTotal = this.config.addons.filter(a => a.checked).reduce((sum, a) => sum + a.price, 0);
    let incentivesTotal = this.config.incentives.filter(i => i.checked).reduce((sum, i) => {
      return sum + (this.basePrice * (i.percent / 100)); // Instructions say "2% of Unit Price applied"
    }, 0);

    this.state.totalPrice = this.basePrice + addonsTotal - incentivesTotal;

    // 2. Calculate Closing Costs
    let docStamps = this.state.totalPrice * (this.config.closingCosts.docStampsPercent / 100);
    let titleInsurance = this.state.totalPrice * (this.config.closingCosts.titleInsurancePercent / 100);
    this.state.totalClosingCosts = docStamps + titleInsurance + this.config.closingCosts.hoaCapitalContribution + this.config.closingCosts.recordingFees;

    // 3. Calculate Annual Ownership Costs
    let annualPropertyTax = this.state.totalPrice * (this.config.ownershipCosts.propertyTaxPercent / 100);
    this.state.totalAnnualCosts = annualPropertyTax + this.config.ownershipCosts.hoaFeesAnnual + this.config.ownershipCosts.insuranceAnnual;

    // 4. Calculate Mortgage
    let downPaymentAmount = this.state.totalPrice * (this.config.mortgage.downPaymentPercent / 100);
    this.state.loanAmount = this.state.totalPrice - downPaymentAmount;

    let p = this.state.loanAmount;
    let r = this.config.mortgage.interestRate / 100 / 12; // monthly interest rate
    let n = this.config.mortgage.loanTerm * 12; // number of months
    
    // PMT Formula: P * (r(1+r)^n) / ((1+r)^n - 1)
    if (r > 0 && n > 0) {
      let calcPow = Math.pow(1 + r, n);
      this.state.monthlyMortgage = p * ((r * calcPow) / (calcPow - 1));
    } else if (n > 0) {
      this.state.monthlyMortgage = p / n; // 0% interest
    } else {
      this.state.monthlyMortgage = 0;
    }

    this.state.monthlyPropertyTax = annualPropertyTax / 12;
    this.state.monthlyHOA = this.config.ownershipCosts.hoaFeesAnnual / 12;
    this.state.monthlyInsurance = this.config.ownershipCosts.insuranceAnnual / 12;

    this.state.monthlyPayment = this.state.monthlyMortgage + this.state.monthlyPropertyTax + this.state.monthlyHOA + this.state.monthlyInsurance;

    this.updateDOM();
  }

  updateDOM() {
    // Helper to safely set text content
    const setContent = (selector, value) => {
        const els = this.container.querySelectorAll(selector);
        els.forEach(el => el.textContent = value);
    };

    setContent('[data-view="totalPrice"]', `${this.currency_label}${this.formatCurrency(this.state.totalPrice)}`);
    setContent('[data-view="basePrice"]', `${this.currency_label}${this.formatCurrency(this.basePrice)}`);
    setContent('[data-view="closingCostsTotal"]', `${this.currency_label}${this.formatCurrency(this.state.totalClosingCosts)}`);
    
    // Closing costs breakdown
    setContent('[data-view="cc-stamps"]', `${this.currency_label}${this.formatCurrency(this.state.totalPrice * (this.config.closingCosts.docStampsPercent / 100))}`);
    setContent('[data-view="cc-insurance"]', `${this.currency_label}${this.formatCurrency(this.state.totalPrice * (this.config.closingCosts.titleInsurancePercent / 100))}`);
    
    // Annual costs
    setContent('[data-view="ac-taxes"]', `${this.currency_label}${this.formatCurrency(this.state.totalPrice * (this.config.ownershipCosts.propertyTaxPercent / 100))}/yr`);
    setContent('[data-view="annualCostsTotal"]', `${this.currency_label}${this.formatCurrency(this.state.totalAnnualCosts)}/YR`);
    setContent('[data-view="monthlyNonMortgage"]', `= ${this.currency_label}${this.formatCurrency(this.state.totalAnnualCosts / 12)}`);

    // Mortgage calculator results
    setContent('[data-view="downPaymentAmount"]', `${this.currency_label}${this.formatCurrency(this.state.totalPrice * (this.config.mortgage.downPaymentPercent/100))}`);
    setContent('[data-view="loanAmount"]', `${this.currency_label}${this.formatCurrency(this.state.loanAmount)}`);
    setContent('[data-view="mc-pmt"]', `${this.currency_label}${this.formatCurrency(this.state.monthlyMortgage)}/mo`);
    setContent('[data-view="mc-taxes"]', `${this.currency_label}${this.formatCurrency(this.state.monthlyPropertyTax)}/mo`);
    setContent('[data-view="mc-hoa"]', `${this.currency_label}${this.formatCurrency(this.state.monthlyHOA)}/mo`);
    setContent('[data-view="mc-insurance"]', `${this.currency_label}${this.formatCurrency(this.state.monthlyInsurance)}/mo`);
    setContent('[data-view="totalMonthlyPayment"]', `${this.currency_label}${this.formatCurrency(this.state.monthlyPayment)}`);

    // Mortgage dynamic downpayment info for highlight block
    setContent('[data-view="downPaymentPercent"]', `${this.config.mortgage.downPaymentPercent}`);
    setContent('[data-view="interestRateDisplay"]', `${this.config.mortgage.interestRate}`);
    setContent('[data-view="loanTermDisplay"]', `${this.config.mortgage.loanTerm}`);

    // Timeline payment schedule
    setContent('[data-view="tl-contract"]', `${this.currency_label}${this.formatCurrency(this.state.totalPrice * (this.config.timeline.contractPercent/100))}`);
    setContent('[data-view="tl-p2"]', `${this.currency_label}${this.formatCurrency(this.state.totalPrice * (this.config.timeline.groundbreakingPercent/100))}`);
    setContent('[data-view="tl-p3"]', `${this.currency_label}${this.formatCurrency(this.state.totalPrice * (this.config.timeline.topOffPercent/100))}`);
    setContent('[data-view="tl-closing"]', `${this.currency_label}${this.formatCurrency(this.state.totalPrice * (this.config.timeline.closingPercent/100))}`);
  }

  // Sub-templates
  renderAddons() {
    return this.config.addons.map(addon => {
      const name = this.i18n?.t ? this.i18n.t(`PaymentCalculator.Settings.${addon.id}`, { defaultValue: addon.name }) : addon.name;
      const desc = this.i18n?.t ? this.i18n.t(`PaymentCalculator.Settings.${addon.id}_desc`, { defaultValue: addon.desc }) : addon.desc;
      return `
        <div class="payment-calculator__toggle-item">
          <label>
            <div class="payment-calculator__toggle-icon">${addon.icon || ''}</div>
            <div class="payment-calculator__toggle-item-info">
              <div class="payment-calculator__toggle-title">${name}</div>
              <div class="payment-calculator__toggle-desc">${desc}</div>
            </div>
            <div class="payment-calculator__toggle-price">
              ${this.currency_label}${this.formatCurrency(addon.price)}
            </div>
            <div class="payment-calculator__switch">
              <input type="checkbox" data-calc-toggle data-type="addon" data-id="${addon.id}" ${addon.checked ? 'checked' : ''}>
              <span class="slider round"></span>
            </div>
          </label>
        </div>
      `;
    }).join('');
  }

  renderIncentives() {
    return this.config.incentives.map(incentive => {
      const name = this.i18n?.t ? this.i18n.t(`PaymentCalculator.Settings.${incentive.id}`, { defaultValue: incentive.name }) : incentive.name;
      const desc = this.i18n?.t ? this.i18n.t(`PaymentCalculator.Settings.${incentive.id}_desc`, { defaultValue: incentive.desc }) : incentive.desc;
      return `
        <div class="payment-calculator__toggle-item">
          <label>
            <div class="payment-calculator__toggle-icon">${incentive.icon || ''}</div>
            <div class="payment-calculator__toggle-item-info">
              <div class="payment-calculator__toggle-title">${name}</div>
              <div class="payment-calculator__toggle-desc">${desc}</div>
            </div>
            <div class="payment-calculator__switch">
              <input type="checkbox" data-calc-toggle data-type="incentive" data-id="${incentive.id}" ${incentive.checked ? 'checked' : ''}>
              <span class="slider round"></span>
            </div>
          </label>
        </div>
      `;
    }).join('');
  }

  template() {
    const t = (key, fallback, options = {}) => {
      return this.i18n?.t ? this.i18n.t(`PaymentCalculator.${key}`, { defaultValue: fallback, ...options }) : fallback;
    };

    // Icons
    const iconCheck = `<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none">
  <path fill-rule="evenodd" clip-rule="evenodd" d="M17.3468 7.64332C17.1499 7.45007 16.8333 7.45247 16.6398 7.64918L10.1203 14.2859L7.35269 11.4675C7.15917 11.2709 6.84256 11.2683 6.64566 11.4617C6.44915 11.6552 6.44661 11.9718 6.6398 12.1687L9.7648 15.3504C9.85873 15.4459 9.98729 15.4997 10.1212 15.4998C10.2552 15.4998 10.3837 15.4458 10.4777 15.3504L17.3527 8.35035C17.5461 8.15342 17.5436 7.83684 17.3468 7.64332Z" fill="#1A1E21"/>
</svg>`;
    const iconDoc = `<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none">
  <path fill-rule="evenodd" clip-rule="evenodd" d="M8.25 4.5C7.76652 4.5 7.31581 4.71592 6.99316 5.07715C6.67228 5.43656 6.50011 5.9138 6.5 6.40039V17.5996C6.5 18.0862 6.67232 18.5634 6.99316 18.9229C7.31583 19.2842 7.76641 19.5 8.25 19.5H15.75C16.2336 19.5 16.6842 19.2842 17.0068 18.9229C17.3277 18.5634 17.5 18.0862 17.5 17.5996V9.2002C17.5003 8.92011 17.4513 8.64115 17.3545 8.37988C17.2817 8.18368 17.1822 7.99859 17.0596 7.83203L16.9297 7.67188L14.6875 5.16113C14.5046 4.95586 14.2841 4.78944 14.0371 4.6748C13.7897 4.56002 13.5219 4.50062 13.25 4.50098V4.5H8.25ZM12.75 5.5V8.5C12.75 8.80101 12.8569 9.0999 13.0605 9.32812C13.266 9.55806 13.5573 9.7002 13.875 9.7002H16.5V17.5996C16.5 17.8553 16.4084 18.0913 16.2607 18.2568C16.1146 18.4205 15.9294 18.5 15.75 18.5H8.25C8.07056 18.5 7.88543 18.4205 7.73926 18.2568C7.59156 18.0913 7.5 17.8553 7.5 17.5996V6.40039C7.50011 6.14473 7.59152 5.90863 7.73926 5.74316C7.88539 5.57964 8.07066 5.5 8.25 5.5H12.75ZM9.5 15C9.22401 15 9.00025 15.2241 9 15.5C9 15.7761 9.22386 16 9.5 16H14.5C14.7761 16 15 15.7761 15 15.5C14.9998 15.2241 14.776 15 14.5 15H9.5ZM9.5 12.2002C9.22401 12.2002 9.00025 12.4243 9 12.7002C9.0001 12.9762 9.22392 13.2002 9.5 13.2002H14.5C14.7761 13.2002 14.9999 12.9762 15 12.7002C14.9998 12.4243 14.776 12.2002 14.5 12.2002H9.5ZM9.5 9.40039C9.22401 9.40039 9.00025 9.62446 9 9.90039C9.00021 10.1764 9.22399 10.4004 9.5 10.4004H10.75C11.026 10.4004 11.2498 10.1764 11.25 9.90039C11.2498 9.62446 11.026 9.40039 10.75 9.40039H9.5ZM13.8496 5.73438L13.9424 5.82715L16.1846 8.33887L16.1855 8.33984C16.2763 8.44084 16.3509 8.56323 16.4053 8.7002H13.875C13.8613 8.7002 13.8346 8.69455 13.8057 8.66211C13.7752 8.62777 13.75 8.56994 13.75 8.5V5.6582C13.7839 5.68131 13.8177 5.70649 13.8496 5.73438Z" fill="#1A1E21"/>
</svg>`;
    const iconBuilding = `<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none">
  <path d="M12 4.5C11.724 4.5 11.5002 4.72407 11.5 5V6.59961H10.333C9.57371 6.5997 8.85045 6.91718 8.32129 7.47266C7.79297 8.0274 7.50016 8.77531 7.5 9.5498C7.5 10.3243 7.79307 11.0721 8.32129 11.627C8.85047 12.1826 9.57359 12.4999 10.333 12.5H11.5V16.4004H8C7.72401 16.4004 7.50025 16.6245 7.5 16.9004C7.50021 17.1764 7.72399 17.4004 8 17.4004H11.5V19C11.5 19.2761 11.7239 19.5 12 19.5C12.2761 19.5 12.5 19.2761 12.5 19V17.4004H13.667C14.4264 17.4003 15.1495 17.083 15.6787 16.5273C16.207 15.9725 16.5 15.2247 16.5 14.4502C16.4999 13.6757 16.207 12.9278 15.6787 12.373C15.1495 11.8176 14.4263 11.5001 13.667 11.5H12.5V7.59961H15.333C15.6091 7.59961 15.833 7.37575 15.833 7.09961C15.8325 6.82386 15.6089 6.59961 15.333 6.59961H12.5V5C12.4998 4.72407 12.276 4.5 12 4.5ZM13.667 12.5C14.1448 12.5001 14.6083 12.6996 14.9541 13.0625C15.3007 13.4264 15.4999 13.9255 15.5 14.4502C15.5 14.9748 15.3006 15.4739 14.9541 15.8379C14.6083 16.2008 14.1449 16.4003 13.667 16.4004H12.5V12.5H13.667ZM11.5 7.59961V11.5H10.333C9.85505 11.4999 9.39171 11.3005 9.0459 10.9375C8.69934 10.5735 8.5 10.0745 8.5 9.5498C8.50016 9.02521 8.69934 8.52599 9.0459 8.16211C9.39167 7.79937 9.85525 7.5997 10.333 7.59961H11.5Z" fill="#1A1E21"/>
</svg>`;
    const iconArrowUp = `<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none">
  <path d="M12 4.5C11.724 4.5 11.5002 4.72407 11.5 5V6.59961H10.333C9.57371 6.5997 8.85045 6.91718 8.32129 7.47266C7.79297 8.0274 7.50016 8.77531 7.5 9.5498C7.5 10.3243 7.79307 11.0721 8.32129 11.627C8.85047 12.1826 9.57359 12.4999 10.333 12.5H11.5V16.4004H8C7.72401 16.4004 7.50025 16.6245 7.5 16.9004C7.50021 17.1764 7.72399 17.4004 8 17.4004H11.5V19C11.5 19.2761 11.7239 19.5 12 19.5C12.2761 19.5 12.5 19.2761 12.5 19V17.4004H13.667C14.4264 17.4003 15.1495 17.083 15.6787 16.5273C16.207 15.9725 16.5 15.2247 16.5 14.4502C16.4999 13.6757 16.207 12.9278 15.6787 12.373C15.1495 11.8176 14.4263 11.5001 13.667 11.5H12.5V7.59961H15.333C15.6091 7.59961 15.833 7.37575 15.833 7.09961C15.8325 6.82386 15.6089 6.59961 15.333 6.59961H12.5V5C12.4998 4.72407 12.276 4.5 12 4.5ZM13.667 12.5C14.1448 12.5001 14.6083 12.6996 14.9541 13.0625C15.3007 13.4264 15.4999 13.9255 15.5 14.4502C15.5 14.9748 15.3006 15.4739 14.9541 15.8379C14.6083 16.2008 14.1449 16.4003 13.667 16.4004H12.5V12.5H13.667ZM11.5 7.59961V11.5H10.333C9.85505 11.4999 9.39171 11.3005 9.0459 10.9375C8.69934 10.5735 8.5 10.0745 8.5 9.5498C8.50016 9.02521 8.69934 8.52599 9.0459 8.16211C9.39167 7.79937 9.85525 7.5997 10.333 7.59961H11.5Z" fill="#1A1E21"/>
</svg>`;
    const iconKey = `<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 16 16" fill="none">
  <path fill-rule="evenodd" clip-rule="evenodd" d="M8.31641 0.612493C8.15528 0.480993 7.93229 0.464868 7.75586 0.563665L7.68359 0.612493L1.68359 5.51288C1.56736 5.60784 1.5 5.75048 1.5 5.90058V13.5998C1.5 14.096 1.68749 14.5768 2.02832 14.9348C2.36997 15.2935 2.83881 15.5001 3.33301 15.5002H12.667C13.1612 15.5001 13.63 15.2935 13.9717 14.9348C14.3125 14.5768 14.5 14.096 14.5 13.5998V5.90058C14.5 5.75048 14.4326 5.60784 14.3164 5.51288L8.31641 0.612493ZM13.5 6.13691V13.5998C13.5 13.8462 13.4062 14.0782 13.2471 14.2453C13.0888 14.4114 12.8797 14.5001 12.667 14.5002H10.5V8.00019C10.5 7.72405 10.2761 7.50019 10 7.50019H6C5.72386 7.50019 5.5 7.72405 5.5 8.00019V14.5002H3.33301C3.12027 14.5001 2.9112 14.4114 2.75293 14.2453C2.59377 14.0782 2.5 13.8462 2.5 13.5998V6.13691L8 1.6457L13.5 6.13691ZM9.5 8.50019V14.5002H6.5V8.50019H9.5Z" fill="#1A1E21"/>
</svg>`;
    const iconInfo = `<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none">
  <path fill-rule="evenodd" clip-rule="evenodd" d="M19.5 6C19.4999 5.86755 19.4472 5.74015 19.3535 5.64648C19.2598 5.55286 19.1325 5.5 19 5.5C16.8386 5.5 14.2359 4.23551 12.4307 2.65723V2.65625C12.3101 2.55517 12.1575 2.5 12 2.5C11.8423 2.5 11.689 2.55487 11.5684 2.65625C9.77361 4.22408 7.16181 5.5 5 5.5C4.8675 5.5 4.74023 5.55286 4.64648 5.64648C4.55282 5.74015 4.50012 5.86755 4.5 6V13C4.5 15.3679 5.32285 17.1184 6.62891 18.4561C7.94858 19.8076 9.78425 20.7603 11.833 21.4678L11.8447 21.4717C11.9256 21.5018 12.0123 21.5103 12.0967 21.4971L12.1797 21.4766C14.2221 20.7642 16.0542 19.81 17.3721 18.458C18.6772 17.1189 19.5 15.3679 19.5 13V6ZM12.0098 15.5C12.2858 15.5 12.5095 15.7241 12.5098 16C12.5098 16.2761 12.2859 16.5 12.0098 16.5H12C11.7239 16.5 11.5 16.2761 11.5 16C11.5002 15.7241 11.724 15.5 12 15.5H12.0098ZM11.5 12V8C11.5002 7.72406 11.724 7.5 12 7.5C12.276 7.5 12.4998 7.72406 12.5 8V12C12.5 12.2761 12.2761 12.5 12 12.5C11.7239 12.5 11.5 12.2761 11.5 12ZM20.5 13C20.5 15.632 19.5727 17.6319 18.0879 19.1553C16.6167 20.6647 14.6206 21.6854 12.5049 22.4229L12.5 22.4238C12.1733 22.5344 11.8183 22.5296 11.4951 22.4092V22.4082C9.37839 21.676 7.38311 20.6598 5.91309 19.1543C4.42694 17.632 3.5 15.6318 3.5 13V6C3.50012 5.60234 3.65825 5.22065 3.93945 4.93945C4.22074 4.65829 4.60228 4.5 5 4.5C6.83814 4.5 9.22589 3.3764 10.9111 1.9043L10.915 1.90039C11.2174 1.64204 11.6023 1.5 12 1.5C12.348 1.5 12.6861 1.60839 12.9678 1.80859L13.085 1.90039L13.0889 1.9043C14.7836 3.386 17.1614 4.5 19 4.5C19.3977 4.5 19.7793 4.65829 20.0605 4.93945C20.3417 5.22065 20.4999 5.60234 20.5 6V13Z" fill="#1A1E21"/>
</svg>`;
    const iconPhone = `<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none">
  <path fill-rule="evenodd" clip-rule="evenodd" d="M7.63379 3.56456C7.2172 3.16857 6.56527 3.14451 6.11914 3.49034L6.03223 3.56456L4.15625 5.34874C3.47655 5.99487 3.18033 6.81943 3.2666 7.76769C3.3504 8.68872 3.79109 9.70444 4.52246 10.797C5.70226 12.5595 7.4494 14.2177 8.17383 14.9064L8.86914 15.5568C9.77509 16.383 11.2568 17.6491 12.8096 18.5568C14.1233 19.3244 15.3378 19.7501 16.4033 19.7501C17.2964 19.75 18.0835 19.4499 18.7129 18.8517L20.4043 17.2443C20.5349 17.1201 20.6313 16.9677 20.6885 16.8009L20.748 16.7755V16.4474C20.7479 16.1437 20.6234 15.8592 20.4043 15.6515L17.0225 12.4366C16.8051 12.23 16.518 12.1203 16.2217 12.1202C15.9622 12.1202 15.7103 12.2043 15.5059 12.3634L15.4209 12.4366L13.708 14.0636C12.834 13.4473 11.9842 12.7481 11.1777 11.9816C10.5059 11.343 9.8841 10.6711 9.31934 9.98449L11.0156 8.37218C11.4743 7.93602 11.4747 7.21659 11.0166 6.78038H11.0156L7.63379 3.56456ZM6.7207 4.29015C6.77959 4.23441 6.88606 4.23476 6.94434 4.29015L10.3271 7.50499C10.352 7.52878 10.3603 7.55438 10.3604 7.57628C10.3604 7.59825 10.352 7.62388 10.3271 7.64757L8.29395 9.58019L7.96387 9.89367L8.24609 10.2511C8.91431 11.1011 9.66838 11.9277 10.4883 12.7071C11.4343 13.6064 12.4405 14.4189 13.4785 15.1212L13.8115 15.3458L14.1035 15.0694L16.1094 13.1622C16.1353 13.1377 16.1733 13.1202 16.2217 13.1202C16.2702 13.1203 16.3078 13.1374 16.333 13.1612L19.7158 16.3771L19.7168 16.378C19.7395 16.3998 19.7479 16.4228 19.748 16.4474V16.4484C19.7479 16.472 19.7396 16.4958 19.7158 16.5187L18.0244 18.1271C17.5918 18.5383 17.0554 18.75 16.4033 18.7501C15.5891 18.7501 14.5541 18.4184 13.3135 17.6935C11.3566 16.5496 9.49169 14.7794 8.86328 14.1818C8.1297 13.4844 6.46261 11.8973 5.35352 10.2403C4.66689 9.21462 4.32505 8.36213 4.2627 7.67687C4.20289 7.01899 4.39688 6.49916 4.84473 6.07335L6.7207 4.29015Z" fill="#1A1E21"/>
</svg>`;

    return `
      <div class="payment-calculator-wrapper">
        <div class="payment-calculator">
          
          <!-- LEFT SCROLLING COLUMN -->
          <div class="payment-calculator__left">
            
            <div class="payment-calculator__section payment-calculator__timeline">
              <h3 class="payment-calculator__section-title payment-calculator__accordion-trigger">
              <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none">
                <path d="M12 3.5C7.30561 3.5 3.50005 7.30562 3.5 12C3.5 16.6944 7.30558 20.5 12 20.5C16.6944 20.5 20.5 16.6944 20.5 12C20.5 7.30562 16.6944 3.5 12 3.5ZM12 4.5C16.1421 4.5 19.5 7.85791 19.5 12C19.5 16.1421 16.1421 19.5 12 19.5C7.85786 19.5 4.5 16.1421 4.5 12C4.50005 7.85791 7.85789 4.5 12 4.5ZM12 6.7002C11.7239 6.7002 11.5 6.92409 11.5 7.2002V12C11.5 12.1894 11.607 12.3626 11.7764 12.4473L14.9766 14.0469C15.2236 14.1704 15.524 14.0702 15.6475 13.8232C15.7706 13.5763 15.6707 13.2758 15.4238 13.1523L12.5 11.6904V7.2002C12.5 6.92409 12.2761 6.7002 12 6.7002Z" fill="#1A1E21"/>
              </svg>
              
              ${t('timeline_title', 'Purchase Timeline & Payment Schedule')}
              <svg 
                class="payment-calculator__accordion-icon" 
                width="20" 
                height="20" 
                viewBox="0 0 24 24" 
                fill="none" 
                  
                stroke-width="2" 
                stroke-linecap="round" 
                stroke-linejoin="round"
              >
                <path d="M6 9l6 6 6-6"/>
              </svg>
              </h3>
              <div class="payment-calculator__accordion-content">
              <div class="payment-calculator__timeline-list">
                <div class="payment-calculator__timeline-item">
                  <div class="timeline-icon">${iconCheck}</div>
                  <div class="timeline-info">
                    <h4>${t('timeline_reserve', 'Reserve Unit')}</h4>
                    <p>${t('timeline_reserve_desc', 'Submit refundable deposit to hold your unit')}</p>
                  </div>
                  <div class="timeline-amount">
                    <strong>${this.currency_label}${this.formatCurrency(this.config.timeline.reservationDeposit)}</strong>
                    <small>refundable</small>
                  </div>
                </div>
                <div class="payment-calculator__timeline-item">
                  <div class="timeline-icon">${iconDoc}</div>
                  <div class="timeline-info">
                    <h4>${t('timeline_contract', 'Contract & ID Verification')}</h4>
                    <p>${t('timeline_contract_desc', 'Sign via DocuSign with ID verification<br>{{percent}}% Due at contract', { percent: this.config.timeline.contractPercent })}</p>
                  </div>
                  <div class="timeline-amount">
                    <strong data-view="tl-contract"></strong>
                  </div>
                </div>
                <div class="payment-calculator__timeline-item">
                  <div class="timeline-icon">${iconBuilding}</div>
                  <div class="timeline-info">
                    <h4>${t('timeline_groundbreaking', 'Groundbreaking')}</h4>
                    <p>${t('timeline_groundbreaking_desc', '{{percent}}% Due at groundbreaking', { percent: this.config.timeline.groundbreakingPercent })}</p>
                  </div>
                  <div class="timeline-amount">
                    <strong data-view="tl-p2"></strong>
                  </div>
                </div>
                <div class="payment-calculator__timeline-item">
                  <div class="timeline-icon">${iconArrowUp}</div>
                  <div class="timeline-info">
                    <h4>${t('timeline_topoff', 'Top Off')}</h4>
                    <p>${t('timeline_topoff_desc', '{{percent}}% Due at Top Off stage', { percent: this.config.timeline.topOffPercent })}</p>
                  </div>
                  <div class="timeline-amount">
                    <strong data-view="tl-p3"></strong>
                  </div>
                </div>
                <div class="payment-calculator__timeline-item is-last">
                  <div class="timeline-icon">${iconKey}</div>
                  <div class="timeline-info">
                    <h4>${t('timeline_closing', 'Closing')}</h4>
                    <p>${t('timeline_closing_desc', 'Final walkthrough, title company, receive keys<br>{{percent}}% Balance Due at closing', { percent: this.config.timeline.closingPercent })}</p>
                  </div>
                  <div class="timeline-amount">
                    <strong data-view="tl-closing"></strong>
                  </div>
                </div>
              </div>
              </div>
              <div class="payment-calculator__row-total">
                <span>${t('timeline_total', 'TOTAL PURCHASE PRICE')}</span><strong data-view="totalPrice"></strong>
              </div>
            </div>

            <div class="payment-calculator__section payment-calculator__breakdown">
              <h3 class="payment-calculator__section-title payment-calculator__accordion-trigger">
              <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none">
                <path fill-rule="evenodd" clip-rule="evenodd" d="M8.25 4.5C7.76652 4.5 7.31581 4.71592 6.99316 5.07715C6.67228 5.43656 6.50011 5.9138 6.5 6.40039V17.5996C6.5 18.0862 6.67232 18.5634 6.99316 18.9229C7.31583 19.2842 7.76641 19.5 8.25 19.5H15.75C16.2336 19.5 16.6842 19.2842 17.0068 18.9229C17.3277 18.5634 17.5 18.0862 17.5 17.5996V9.2002C17.5003 8.92011 17.4513 8.64115 17.3545 8.37988C17.2817 8.18368 17.1822 7.99859 17.0596 7.83203L16.9297 7.67188L14.6875 5.16113C14.5046 4.95586 14.2841 4.78944 14.0371 4.6748C13.7897 4.56002 13.5219 4.50062 13.25 4.50098V4.5H8.25ZM12.75 5.5V8.5C12.75 8.80101 12.8569 9.0999 13.0605 9.32812C13.266 9.55806 13.5573 9.7002 13.875 9.7002H16.5V17.5996C16.5 17.8553 16.4084 18.0913 16.2607 18.2568C16.1146 18.4205 15.9294 18.5 15.75 18.5H8.25C8.07056 18.5 7.88543 18.4205 7.73926 18.2568C7.59156 18.0913 7.5 17.8553 7.5 17.5996V6.40039C7.50011 6.14473 7.59152 5.90863 7.73926 5.74316C7.88539 5.57964 8.07066 5.5 8.25 5.5H12.75ZM9.5 15C9.22401 15 9.00025 15.2241 9 15.5C9 15.7761 9.22386 16 9.5 16H14.5C14.7761 16 15 15.7761 15 15.5C14.9998 15.2241 14.776 15 14.5 15H9.5ZM9.5 12.2002C9.22401 12.2002 9.00025 12.4243 9 12.7002C9.0001 12.9762 9.22392 13.2002 9.5 13.2002H14.5C14.7761 13.2002 14.9999 12.9762 15 12.7002C14.9998 12.4243 14.776 12.2002 14.5 12.2002H9.5ZM9.5 9.40039C9.22401 9.40039 9.00025 9.62446 9 9.90039C9.00021 10.1764 9.22399 10.4004 9.5 10.4004H10.75C11.026 10.4004 11.2498 10.1764 11.25 9.90039C11.2498 9.62446 11.026 9.40039 10.75 9.40039H9.5ZM13.8496 5.73438L13.9424 5.82715L16.1846 8.33887L16.1855 8.33984C16.2763 8.44084 16.3509 8.56323 16.4053 8.7002H13.875C13.8613 8.7002 13.8346 8.69455 13.8057 8.66211C13.7752 8.62777 13.75 8.56994 13.75 8.5V5.6582C13.7839 5.68131 13.8177 5.70649 13.8496 5.73438Z" fill="#1A1E21"/>
              </svg>
              ${t('closing_title', 'Estimated Closing Costs')}
              <svg 
  class="payment-calculator__accordion-icon" 
  width="20" 
  height="20" 
  viewBox="0 0 24 24" 
  fill="none" 
    
  stroke-width="2" 
  stroke-linecap="round" 
  stroke-linejoin="round"
>
  <path d="M6 9l6 6 6-6"/>
</svg>

              </h3>
              <div class="payment-calculator__accordion-content">
              <div class="payment-calculator__breakdown-list">
                <div class="payment-calculator__row"><span>${t('closing_stamps', 'Documentary Stamps')} (${this.config.closingCosts.docStampsPercent}%)</span><span data-view="cc-stamps"></span></div>
                <div class="payment-calculator__row"><span>${t('closing_insurance', 'Title Insurance')} (${this.config.closingCosts.titleInsurancePercent}%)</span><span data-view="cc-insurance"></span></div>
                <div class="payment-calculator__row"><span>${t('closing_hoa', 'HOA Capital Contribution')}</span><span>${this.currency_label}${this.formatCurrency(this.config.closingCosts.hoaCapitalContribution)}</span></div>
                <div class="payment-calculator__row"><span>${t('closing_recording', 'Recording Fees')}</span><span>${this.currency_label}${this.formatCurrency(this.config.closingCosts.recordingFees)}</span></div>
              </div>
              </div>
              
              <div class="payment-calculator__row-total">
                <span>${t('closing_total', 'TOTAL CLOSING COSTS')}</span><span data-view="closingCostsTotal"></span>
              </div>
            </div>

            <div class="payment-calculator__section payment-calculator__mortgage">
              <h3 class="payment-calculator__section-title payment-calculator__accordion-trigger">
              <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none">
                <path d="M7.5 3.5C6.36581 3.5 5.50043 4.47106 5.5 5.59961V18.4004C5.5002 19.5291 6.36565 20.5 7.5 20.5H16.5C17.6343 20.5 18.4998 19.5291 18.5 18.4004V5.59961C18.4996 4.47106 17.6342 3.5 16.5 3.5H7.5ZM16.5 4.5C17.0221 4.5 17.4996 4.96165 17.5 5.59961V18.4004C17.4998 19.0386 17.0223 19.5 16.5 19.5H7.5C6.97773 19.5 6.50019 19.0386 6.5 18.4004V5.59961C6.50042 4.96165 6.97785 4.5 7.5 4.5H16.5ZM15 13.0996C14.7241 13.0996 14.5005 13.3239 14.5 13.5996V16.7998C14.5 17.0759 14.7239 17.2998 15 17.2998C15.2761 17.2998 15.5 17.0759 15.5 16.7998V13.5996C15.4995 13.3239 15.2759 13.0996 15 13.0996ZM12 16.2998C11.7241 16.2998 11.5004 16.524 11.5 16.7998C11.5 17.0759 11.7239 17.2998 12 17.2998H12.0078C12.2838 17.2996 12.5078 17.0758 12.5078 16.7998C12.5075 16.5241 12.2836 16.3 12.0078 16.2998H12ZM9 16.2998C8.72408 16.2998 8.50035 16.524 8.5 16.7998C8.5 17.0759 8.72386 17.2998 9 17.2998H9.00781C9.28381 17.2996 9.50781 17.0758 9.50781 16.7998C9.50746 16.5241 9.28359 16.3 9.00781 16.2998H9ZM12 13.0996C11.7241 13.0996 11.5005 13.3239 11.5 13.5996C11.5 13.8758 11.7239 14.0996 12 14.0996H12.0078C12.2838 14.0994 12.5078 13.8756 12.5078 13.5996C12.5074 13.324 12.2835 13.0998 12.0078 13.0996H12ZM9 13.0996C8.72414 13.0996 8.50046 13.3239 8.5 13.5996C8.5 13.8758 8.72386 14.0996 9 14.0996H9.00781C9.28381 14.0994 9.50781 13.8756 9.50781 13.5996C9.50735 13.324 9.28353 13.0998 9.00781 13.0996H9ZM15 9.90039C14.724 9.90039 14.5002 10.1245 14.5 10.4004C14.5002 10.6764 14.724 10.9004 15 10.9004H15.0078C15.2837 10.9002 15.5076 10.6762 15.5078 10.4004C15.5076 10.1246 15.2837 9.90056 15.0078 9.90039H15ZM12 9.90039C11.724 9.90039 11.5002 10.1245 11.5 10.4004C11.5002 10.6764 11.724 10.9004 12 10.9004H12.0078C12.2837 10.9002 12.5076 10.6762 12.5078 10.4004C12.5076 10.1246 12.2837 9.90056 12.0078 9.90039H12ZM9 9.90039C8.72401 9.90039 8.50025 10.1245 8.5 10.4004C8.50021 10.6764 8.72399 10.9004 9 10.9004H9.00781C9.28368 10.9002 9.5076 10.6762 9.50781 10.4004C9.50756 10.1246 9.28366 9.90056 9.00781 9.90039H9ZM9 6.7002C8.72401 6.7002 8.50025 6.92426 8.5 7.2002C8.50011 7.47625 8.72392 7.7002 9 7.7002H15C15.2761 7.70019 15.4999 7.47625 15.5 7.2002C15.4998 6.92426 15.276 6.7002 15 6.7002H9Z" fill="#1A1E21"/>
              </svg>
              ${t('mortgage_title', 'Mortgage Calculator')}
              <svg 
  class="payment-calculator__accordion-icon" 
  width="20" 
  height="20" 
  viewBox="0 0 24 24" 
  fill="none" 
    
  stroke-width="2" 
  stroke-linecap="round" 
  stroke-linejoin="round"
>
  <path d="M6 9l6 6 6-6"/>
</svg>

              </h3>
              <div class="payment-calculator__accordion-content">
              
              <div class="payment-calculator__range-group">
                <div class="payment-calculator__range-label">
                  <span>${t('mortgage_down', 'Down Payment')}</span>
                  <span><span data-view="downPaymentPercent"></span>%</span>
                </div>
                <input type="text" data-calc-slider="downPayment">
              </div>

              <div class="payment-calculator__range-group">
                <div class="payment-calculator__range-label">
                  <span>${t('mortgage_interest', 'Interest Rate')}</span>
                  <span><span data-view="interestRateDisplay">${this.config.mortgage.interestRate}</span>%</span>
                </div>
                <input type="text" data-calc-slider="interestRate">
              </div>

              <div class="payment-calculator__range-group">
                <div class="payment-calculator__range-label">
                  <span>${t('mortgage_term', 'Loan Term')}</span>
                  <span><span data-view="loanTermDisplay">${this.config.mortgage.loanTerm}</span> yrs</span>
                </div>
                <input type="text" data-calc-slider="loanTerm">
              </div>
              <div class="payment-calculator__breakdown-bg-dark">
              <div class="payment-calculator__mortgage-summary">
                <div class="payment-calculator__mortgage-col">
                  <span>${t('mortgage_down', 'Down Payment')}</span>
                  <strong data-view="downPaymentAmount"></strong>
                </div>
                <div class="payment-calculator__mortgage-col">
                  <span>${t('mortgage_loan', 'Loan Amount')}</span>
                  <strong data-view="loanAmount"></strong>
                </div>
              </div>
              <div class="payment-calculator__breakdown--line"></div>
              <div class="payment-calculator__breakdown-list">
                <div class="payment-calculator__row"><span>${t('mortgage_pi', 'Principal & Interest')}</span><span data-view="mc-pmt"></span></div>
                <div class="payment-calculator__row"><span>${t('annual_taxes', 'Property Taxes')}</span><span data-view="mc-taxes"></span></div>
                <div class="payment-calculator__row"><span>${t('annual_hoa', 'HOA Fees')}</span><span data-view="mc-hoa"></span></div>
                <div class="payment-calculator__row"><span>${t('annual_insurance', 'Insurance')}</span><span data-view="mc-insurance"></span></div>
              </div>
              <div class="payment-calculator__breakdown--line"></div>
              </div>
              </div>
              
              <div class="payment-calculator__row-total">
                <span>${t('mortgage_total', 'TOTAL MONTHLY PAYMENT')}</span><strong data-view="totalMonthlyPayment"></strong>
              </div>
            </div>

            <div class="payment-calculator__section payment-calculator__breakdown">
              <h3 class="payment-calculator__section-title payment-calculator__accordion-trigger">
              <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none">
                <path d="M8.38867 4C8.11263 4.00012 7.88867 4.22393 7.88867 4.5V5.59961H6.05566C4.90723 5.59961 4 6.55377 4 7.7002V18.9004C4.00021 20.0466 4.90736 21 6.05566 21H16.9443C18.0926 21 18.9998 20.0466 19 18.9004V7.7002C19 6.55377 18.0928 5.59961 16.9443 5.59961H15.1113V4.5C15.1113 4.22393 14.8874 4.00012 14.6113 4C14.3352 4 14.1113 4.22386 14.1113 4.5V5.59961H8.88867V4.5C8.88867 4.22386 8.66481 4 8.38867 4ZM18 11.4004V18.9004C17.9998 19.5211 17.514 20 16.9443 20H6.05566C5.486 20 5.0002 19.5211 5 18.9004V11.4004H18ZM16.9443 6.59961C17.5141 6.59961 18 7.07931 18 7.7002V10.4004H5V7.7002C5 7.07931 5.48588 6.59961 6.05566 6.59961H7.88867V7.7002C7.88878 7.97618 8.11269 8.20008 8.38867 8.2002C8.66475 8.2002 8.88857 7.97625 8.88867 7.7002V6.59961H14.1113V7.7002C14.1114 7.97625 14.3353 8.2002 14.6113 8.2002C14.8873 8.20008 15.1112 7.97618 15.1113 7.7002V6.59961H16.9443Z" fill="#1A1E21"/>
              </svg>
              ${t('annual_title', 'Annual Ownership Costs')}
              <svg 
  class="payment-calculator__accordion-icon" 
  width="20" 
  height="20" 
  viewBox="0 0 24 24" 
  fill="none" 
    
  stroke-width="2" 
  stroke-linecap="round" 
  stroke-linejoin="round"
>
  <path d="M6 9l6 6 6-6"/>
</svg>

              </h3>
              <div class="payment-calculator__accordion-content">
              <div class="payment-calculator__breakdown-list">
                <div class="payment-calculator__row"><span>${t('annual_taxes', 'Property Taxes')} (${this.config.ownershipCosts.propertyTaxPercent}%)</span><span data-view="ac-taxes"></span></div>
                <div class="payment-calculator__row"><span>${t('annual_hoa', 'HOA Fees')}</span><span>${this.currency_label}${this.formatCurrency(this.config.ownershipCosts.hoaFeesAnnual)}/yr</span></div>
                <div class="payment-calculator__row"><span>${t('annual_insurance', 'Insurance')}</span><span>${this.currency_label}${this.formatCurrency(this.config.ownershipCosts.insuranceAnnual)}/yr</span></div>
              </div>
              </div>
              <div class="payment-calculator__row-total dark">
              <div class="double-row">
                <p>
                <span>${t('annual_total', 'TOTAL ANNUAL COST')}</span><span data-view="annualCostsTotal"></span>
              </p>
              <p>
                <span>${t('monthly_non_mortgage', 'MONTHLY (NON-MORTGAGE)')}</span><span data-view="monthlyNonMortgage"></span>
              </p>
                </div></div>
            </div>

            <div class="payment-calculator__section">
              <h3 class="payment-calculator__section-title payment-calculator__accordion-trigger">
              <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none">
                <path d="M13.75 16.125C13.75 17.4367 14.8133 18.5 16.125 18.5C17.4367 18.5 18.5 17.4367 18.5 16.125C18.5 14.8133 17.4367 13.75 16.125 13.75C14.8133 13.75 13.75 14.8133 13.75 16.125ZM6.39648 16.8965C6.20122 17.0917 6.20122 17.4083 6.39648 17.6035C6.59175 17.7988 6.90825 17.7988 7.10352 17.6035L17.6035 7.10352C17.7988 6.90825 17.7988 6.59175 17.6035 6.39648C17.4083 6.20122 17.0917 6.20122 16.8965 6.39648L6.39648 16.8965ZM14.75 16.125C14.75 15.3656 15.3656 14.75 16.125 14.75C16.8844 14.75 17.5 15.3656 17.5 16.125C17.5 16.8844 16.8844 17.5 16.125 17.5C15.3656 17.5 14.75 16.8844 14.75 16.125ZM5.5 7.875C5.5 9.18668 6.56332 10.25 7.875 10.25C9.18668 10.25 10.25 9.18668 10.25 7.875C10.25 6.56332 9.18668 5.5 7.875 5.5C6.56332 5.5 5.5 6.56332 5.5 7.875ZM6.5 7.875C6.5 7.11561 7.11561 6.5 7.875 6.5C8.63439 6.5 9.25 7.11561 9.25 7.875C9.25 8.63439 8.63439 9.25 7.875 9.25C7.11561 9.25 6.5 8.63439 6.5 7.875Z" fill="#1A1E21"/>
              </svg>
              ${t('incentives_title', 'Developer Incentives')}
              <svg 
                class="payment-calculator__accordion-icon" 
                width="20" 
                height="20" 
                viewBox="0 0 24 24" 
                fill="none" 
                  
                stroke-width="2" 
                stroke-linecap="round" 
                stroke-linejoin="round"
              >
                <path d="M6 9l6 6 6-6"/>
              </svg>

              </h3>
              <div class="payment-calculator__accordion-content">
              <div class="payment-calculator__toggle-list">
                ${this.renderIncentives()}
              </div>
              </div>
            </div>

            <div class="payment-calculator__section">
              <h3 class="payment-calculator__section-title payment-calculator__accordion-trigger">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none">
                  <path d="M8 2.5C7.33706 2.5 6.70124 2.76371 6.23242 3.23242C5.76368 3.70116 5.50011 4.33711 5.5 5V9.5H4C3.33706 9.5 2.70124 9.76371 2.23242 10.2324C1.76368 10.7012 1.50011 11.3371 1.5 12V19C1.5 19.6629 1.76371 20.2988 2.23242 20.7676C2.70126 21.2364 3.33696 21.5 4 21.5H20C20.663 21.5 21.2987 21.2364 21.7676 20.7676C22.2363 20.2988 22.5 19.6629 22.5 19V9C22.4999 8.33711 22.2363 7.70116 21.7676 7.23242C21.2988 6.76371 20.6629 6.5 20 6.5H18.5V5C18.4999 4.33711 18.2363 3.70116 17.7676 3.23242C17.2988 2.76371 16.6629 2.5 16 2.5H8ZM20 7.5C20.3977 7.5 20.7793 7.65828 21.0605 7.93945C21.3418 8.22066 21.4999 8.60233 21.5 9V19C21.5 19.3977 21.3417 19.7793 21.0605 20.0605C20.7792 20.3419 20.3978 20.5 20 20.5H18.5V7.5H20ZM16 3.5C16.3977 3.5 16.7793 3.65828 17.0605 3.93945C17.3418 4.22066 17.4999 4.60233 17.5 5V20.5H14.5V18C14.4999 17.3371 14.2363 16.7012 13.7676 16.2324C13.2988 15.7637 12.6629 15.5 12 15.5C11.3371 15.5 10.7012 15.7637 10.2324 16.2324C9.76368 16.7012 9.50011 17.3371 9.5 18V20.5H6.5V5C6.50011 4.60233 6.65825 4.22066 6.93945 3.93945C7.22074 3.65828 7.60228 3.5 8 3.5H16ZM12 16.5C12.3977 16.5 12.7793 16.6583 13.0605 16.9395C13.3418 17.2207 13.4999 17.6023 13.5 18V20.5H10.5V18C10.5001 17.6023 10.6582 17.2207 10.9395 16.9395C11.2207 16.6583 11.6023 16.5 12 16.5ZM5.5 10.5V20.5H4C3.60217 20.5 3.22076 20.3419 2.93945 20.0605C2.65828 19.7793 2.5 19.3977 2.5 19V12C2.50011 11.6023 2.65825 11.2207 2.93945 10.9395C3.22074 10.6583 3.60228 10.5 4 10.5H5.5ZM10 11.5C9.724 11.5 9.50023 11.7241 9.5 12C9.5 12.2761 9.72386 12.5 10 12.5H14C14.2761 12.5 14.5 12.2761 14.5 12C14.4998 11.7241 14.276 11.5 14 11.5H10ZM10 7.5C9.724 7.5 9.50023 7.72405 9.5 8C9.5 8.27614 9.72386 8.5 10 8.5H14C14.2761 8.5 14.5 8.27614 14.5 8C14.4998 7.72405 14.276 7.5 14 7.5H10Z" fill="#1A1E21"/>
                </svg>
                ${t('addons_title', 'Add-ons & Upgrades')}
                <svg 
                class="payment-calculator__accordion-icon" 
                width="20" 
                height="20" 
                viewBox="0 0 24 24" 
                fill="none" 
                  
                stroke-width="2" 
                stroke-linecap="round" 
                stroke-linejoin="round"
              >
                <path d="M6 9l6 6 6-6"/>
              </svg>
              </h3>
              <div class="payment-calculator__accordion-content">
              <div class="payment-calculator__toggle-list">
                ${this.renderAddons()}
              </div>
              </div>
            </div>

            
          </div><!-- /payment-calculator__left -->

          <!-- RIGHT STICKY COLUMN -->
          <div class="payment-calculator__right">
            <div class="payment-calculator__summary-card">
              <div class="payment-calculator__summary-header">${t('summary_title', 'TOTAL PURCHASE PRICE')}</div>
              <div class="payment-calculator__summary-price" data-view="totalPrice"></div>
              
              <div class="payment-calculator__summary-row">
                <span>${t('summary_base', 'Base Price')}</span><span data-view="basePrice"></span>
              </div>
              <div class="payment-calculator__summary-row">
                <span>${t('closing_total', 'Closing Costs')}</span><span data-view="closingCostsTotal"></span>
              </div>

              <div class="payment-calculator__highlight">
                <div class="payment-calculator__highlight-label">${t('summary_monthly', 'Monthly Payment')}</div>
                <div class="payment-calculator__highlight-amount" data-view="totalMonthlyPayment"></div>
                <div class="payment-calculator__highlight-note">${t('summary_with', 'with')} <span data-view="downPaymentPercent"></span>% ${t('summary_down', 'down')}</div>
              </div>

              <div class="payment-calculator__reserve-info">
                <div class="payment-calculator__reserve-label">
                
                  <span class="icon">${iconInfo}</span> ${t('summary_reserve', 'Reservation Deposit')}
                
                  <div class="payment-calculator__reserve-amount">${this.currency_label}${this.formatCurrency(this.config.timeline.reservationDeposit)}</div>
                </div>
                
              
              <p class="payment-calculator__reserve-desc">${t('summary_reserve_desc', 'Fully refundable. Applied toward purchase price.')}</p>
              </div>
              <button data-action="reserve-unit" class="btn-primary">
              ${t('summary_btn', 'Reserve this Unit')}
          </button>
              
              <div class="payment-calculator__contact">
                ${t('summary_contact', 'Have questions?')}<br>
                <a href="tel:${this.config.contacts.phone.replace(/[^0-9+]/g, '')}" data-global-phone-number>
                  <strong><span class="icon">${iconPhone}</span> ${this.config.contacts.phone}</strong>
                </a>
              </div>
            </div>
          </div><!-- /payment-calculator__right -->

        </div>
      </div>
    `;
  }
}
