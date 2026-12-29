<script>
/*
 * Module-scope payment-attempt tracking.
 *
 * Every execution of captureCreditCard() starts a new attempt with a new id.
 * Response callbacks capture the id they belong to and may only mutate
 * checkout state while they are the latest attempt. This prevents a late
 * failure from an older/abandoned tokenization chain (remount, rapid second
 * submit) from erasing credentials produced by a successful attempt. The
 * counters live in module scope so remounted component instances share them.
 */
let latestAttemptId = 0;
let settledAttemptId = 0;
</script>

<script setup>
import {computed, onBeforeUnmount, onMounted, ref} from "vue";
import {useCheckoutStore} from '../composables/useCheckoutStore';

const store = useCheckoutStore();

const config = store.payment.config;

let apTeanPay = null;
let options = null;
let activeCardComponent = null;
let initWatchdog = null;

const cardErrors = ref([]);

const fieldsReady = ref(false);

const initFailed = ref(false);

const creditCardErrors = computed(() => {

  const field = {ccnumber: 'card number', ccexp: 'expiration date', cvv: 'cvv'};

  return cardErrors.value.map((error, index) => {

    let message = `The ${String(error.message).toLowerCase()}`;

    if (error.message === 'Field is empty') {
      message = `The ${field[error.param]} field is required.`;
    }

    if (index === 0) {
      store.validationError = message;
    }

    return message;

  });
})

function clearInitWatchdog() {
  if (initWatchdog) {
    clearTimeout(initWatchdog);
    initWatchdog = null;
  }
}

function neutralizeAttempt() {
  // Public SDK API only: discard any stored token result and replace the
  // token-event handler of a detached component. Collect.js click handlers
  // left behind by earlier mounts are never removed by the SDK, so this keeps
  // stale chains from starting convert/claim requests after the component
  // (or the attempt) is gone.
  if (activeCardComponent) {
    activeCardComponent.reset();
    activeCardComponent.handleTokenEvent(function () {});
    activeCardComponent = null;
  }
}

function startAttempt() {
  neutralizeAttempt();
  clearInitWatchdog();

  latestAttemptId += 1;
  settledAttemptId = 0;

  // A new attempt invalidates credentials from any previous attempt; they can
  // only be restored by a successful tokenization of this attempt.
  store.payment.credentials = {};
  cardErrors.value = [];
  fieldsReady.value = false;
  initFailed.value = false;

  return latestAttemptId;
}

function makeResponseHandler(attemptId) {
  return function responseHandler(token, error) {

    // A callback from a superseded attempt must never touch checkout state.
    if (attemptId !== latestAttemptId) {
      return;
    }

    if (error) {
      // Once this attempt has settled successfully, late errors from duplicate
      // submissions of the same attempt must not erase its credentials.
      if (settledAttemptId === attemptId) {
        return;
      }
      store.payment.credentials = {};
      cardErrors.value = error;
      return;
    }

    if (token) {

      settledAttemptId = attemptId;

      token = JSON.parse(JSON.stringify(token));

      store.payment.additional = [
        {
          field: 'card_Number',
          label: 'Card Number',
          value: token.cardInfo.lastFour.toString().padStart(16, '*'),
          source: store.payment.driver,
          metadata: []
        },
        {
          field: 'card_holder_name',
          label: 'Card holder Name',
          value: store.payment.biller,
          source: store.payment.driver,
          metadata: []
        },
        {
          field: 'card_expiry_date',
          label: 'Card Expiry Date',
          value: token.cardInfo.expirationMonth.toString().padStart(2, '0') + token.cardInfo.expirationYear.toString().slice(-2),
          source: store.payment.driver,
          metadata: []
        },
        {
          field: 'card_type',
          label: 'Card Type',
          value: token.cardInfo.cardBrand,
          source: store.payment.driver,
          metadata: []
        },
      ];
      store.payment.credentials.card_number = token.cardInfo.lastFour.toString();
      store.payment.credentials.card_expiry = token.cardInfo.expirationMonth.toString().padStart(2, '0') + token.cardInfo.expirationYear.toString().slice(-2);
      store.payment.credentials.card_type = token.cardInfo.cardBrand;
      store.payment.credentials.card_holder_name = store.payment.biller;
      store.payment.credentials.card_token = token.id;

      delete token.id;

      store.payment.additional.push({
        field: 'gateway_response',
        label: 'Gateway Response',
        value: null,
        source: store.payment.driver,
        metadata: token
      });

      cardErrors.value = [];
      store.goNext(true);
    }
  };
}

async function captureCreditCard() {
  const attemptId = startAttempt();

  store.selectPaymentMethod('credit_card');

  const cardComponent = options.create('card', {
    customStyle: store.apteanStyle,
    showLabels: true,
    showPlaceholders: true
  });

  activeCardComponent = cardComponent;

  // The SDK invokes this third argument once the Collect.js fields are ready.
  cardComponent.mount('capture', '#submit', () => {
    fieldsReady.value = true;
    store.validationError = '';
    clearInitWatchdog();
  });

  const expirationDate = new Date();

  expirationDate.setMonth(
      expirationDate.getMonth() + 1
  );

  apTeanPay.createClaim(
      cardComponent,
      {
        name: store.payment.biller,
        addressLine1: store.payment.address,
        addressCity: store.payment.city,
        addressState: store.payment.state,
        addressZip: store.payment.zipCode,
        addressCountry: store.payment.country,
        emailAddress: store.account.email,
        recurring: false,
        phoneCountryCode: store.payment.country === 'US' ? '+1' : '',
        phoneNumber: (store.account.phone ?? store.payment.phone ?? '').replace(/\D/g, ""),
      },
      {
        accountId: config.account_id,
        expirationDate,
        singleUse: false,
      },
      makeResponseHandler(attemptId)
  );

  // The SDK fetches gateway settings and loads Collect.js inside mount()
  // without exposing failures to the application (its promise chain has no
  // catch), so detect the outcome instead: if the card fields never appear,
  // surface a visible error with a retry.
  initWatchdog = setTimeout(() => {
    if (!fieldsReady.value) {
      initFailed.value = true;
      store.validationError = 'The payment gateway could not be initialized. Please click Retry.';
    }
  }, 20000);
}

function retryInit() {
  if (!window.ApteanPay) {
    initFailed.value = true;
    store.validationError = 'The payment gateway script did not load. Please refresh the page and try again.';
    return;
  }

  try {
    apTeanPay = apTeanPay ?? window.ApteanPay(config.api_key, config.product_id, config.tenant_id);
    options = options ?? apTeanPay.components({});
    captureCreditCard();
  } catch (error) {
    initFailed.value = true;
    store.validationError = 'The payment gateway could not be initialized. Please click Retry.';
  }
}

onMounted(async () => {

  try {
    apTeanPay = window.ApteanPay(config.api_key, config.product_id, config.tenant_id);

    options = apTeanPay.components({});

    await captureCreditCard();
  } catch (error) {
    initFailed.value = true;
    store.validationError = 'The payment gateway could not be initialized. Please click Retry.';
  }
});

onBeforeUnmount(() => {
  clearInitWatchdog();
  neutralizeAttempt();
});

</script>

<template>
  <!--  <div class="accordion mt-4" id="apteanAccordion" role="tablist">-->
  <!--        data-toggle="collapse"-->
  <!--        data-target="#aptean-credit-card"-->
  <!--        data-parent="#apteanAccordion"-->
  <!--        aria-expanded="true"-->
  <!--        aria-controls="cenpos-credit-card"-->
  <h4 class="border-bottom pb-2 mb-3">
    <i class="icon-columns mr-0" style="margin-top: -10px"></i>
    Pay with Credit Card
  </h4>
  <div class="row justify-content-between" id="aptean-credit-card">
    <div class="col-12">
      <p>We accept following credit cards:&nbsp;
        <img class="d-inline-block align-middle"
             src="/vendor/widget/img/credit-cards.png"
             style="width: 120px;" alt="Credit Cards">
      </p>
    </div>
    <div class="col-md-6 col-12">
      <div id="capture"></div>
    </div>
    <div class="col-md-6 col-12">
      <ul class="text-danger">
        <li v-for="error in creditCardErrors">{{ error }}</li>
      </ul>
      <div v-if="initFailed" class="alert alert-danger mt-2">
        The payment gateway could not be initialized. Please click Retry.
        <button type="button" class="btn btn-sm btn-primary ml-2" @click.prevent="retryInit">Retry</button>
      </div>
    </div>
  </div>

  <!--    <h4 class="border-bottom pb-2 mt-4 mb-3"
          data-toggle="collapse"
          data-target="#aptean-ach"
          data-parent="#apteanAccordion"
          aria-expanded="true"
          aria-controls="aptean-ach"
      >
        <i class="icon-file mr-0" style="margin-top: -10px"></i>
        Pay with ACH/eCheck
      </h4>
      <div class="row justify-content-between" id="aptean-ach">
        <div class="col-lg-6 col-md-8 col-12">

        </div>
      </div>-->
  <!--  </div>-->
</template>

<style lang="scss">
#capture {
  #ptt-card-container {
    width: 100%;
  }

  #ptt-card-expiry-container {
    display: inline-block;
    width: calc(50% - 0.5rem) !important;
    max-width: calc(50% - 0.5rem) !important;
  }

  #ptt-card-cvv-container {
    display: inline-block;
    width: calc(50% - 0.5rem) !important;
    max-width: calc(50% - 0.5rem) !important;
  }
}
</style>
