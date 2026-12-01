<script setup>
import {computed, onMounted, ref} from 'vue';
import {useCheckoutStore} from './composables/useCheckoutStore';
import steps from './steps.vue';
import navigation from './navigation.vue';
import account from './steps/account.vue';
import shipping from './steps/shipping.vue';
import payment from './steps/payment.vue';
import review from './steps/review.vue';

const props = defineProps({
  cartId: {
    type: Number,
    required: true,
  },
  cartItemCount: {
    type: Number,
    default: 0,
  },
  templateBrandColor: {
    type: String,
    default: '#0da9ef',
  },
  steps: {
    type: Array,
    default: null,
  },
  contact: {
    type: Object,
    default: null,
  },
  customer: {
    type: Object,
    default: null,
  },
  addresses: {
    type: Array,
    default: () => [],
  },
  countries: {
    type: Array,
    default: () => [],
  },
  states: {
    type: Array,
    default: () => [],
  },
  createFavouriteFromCart: {
    type: Boolean,
    default: true,
  },
  allowRequestQuote: {
    type: Boolean,
    default: true,
  },
  allowDraftOrder: {
    type: Boolean,
    default: false,
  },
  creditCardOnly: {
    type: Boolean,
    default: false,
  },
  backToShoppingUrl: {
    type: String,
    default: () => {
      return typeof window !== 'undefined' ? window.location.origin : '/';
    },
  },
  guestCheckout: {
    type: Boolean,
    default: false,
  },
  editable: {
    type: Boolean,
    default: false,
  },
  allowCreateShipping: {
    type: Boolean,
    default: false,
  },
  allowChooseShipping: {
    type: Boolean,
    default: false,
  },
  orderListTitle: {
    type: String,
    default: 'Order List',
  },
  verifyPoNumber: {
    type: Boolean,
    default: false,
  },
  hasShipInstruction: {
    type: Boolean,
    default: true,
  },
  shipTo: {
    type: Number|String,
    required: false,
  },
  paymentTerms: {
    type: Object,
    default: {},
  },
  allowChooseBilling: {
    type: Boolean,
    default: false,
  },
  apteanStyle : {
    type: Object,
    default: {},
  }
});

const store = useCheckoutStore();

store.init(props);

const stepComponents = {account, shipping, payment, review};

const currentStep = computed(
    () => stepComponents[store.currentStep?.component] ?? account
);

const element = ref(null);

onMounted(() => {
  element.value.style.setProperty(
      '--checkout-step-width',
      `${100 / props.steps.length}%`
  );
})

</script>

<template>
  <div class="w-100" ref="element">

    <steps :active="store.activeStep"/>

    <component :is="currentStep"/>

    <div class="alert alert-danger mt-3" role="alert" v-if="store.validationError">
      <i class="icon-ban"></i>
      <strong>&nbsp;Warning:&nbsp;&nbsp;</strong>{{ store.validationError }}
    </div>

    <navigation :active="store.activeStep"/>
  </div>
</template>

<style scoped>
:deep(.form-group) {
  margin-bottom: 4px !important;
}

:deep(.form-group > label) {
  font-weight: 600 !important;
}
:deep(.alert) {
  padding: 1rem !important;
}
</style>