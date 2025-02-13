// @ts-check

// Use JSDoc annotations for type safety
/**
 * @typedef {import("../generated/api").RunInput} RunInput
 * @typedef {import("../generated/api").FunctionRunResult} FunctionRunResult
 */

/**
 * @type {FunctionRunResult}
 */
const NO_CHANGES = {
  operations: [],
};

// The configured entrypoint for the 'purchase.payment-customization.run' extension target
/**
 * @param {RunInput} input
 * @returns {FunctionRunResult}
 */
export function run(input) {
  const country = input.localization.country.isoCode;
  const methodName = "Pay with your bank"; // Change it for new method name
  const myPaymentMethod = input.paymentMethods
      .find(method => method.name.includes(methodName));
  if (country == 'GB') {
    return {
      operations: [{
        move: {
          index: 0,
          paymentMethodId: myPaymentMethod.id
        }
      }]
    };
  }


  if (!myPaymentMethod) {
    return NO_CHANGES;
  }

  // The @shopify/shopify_function package applies JSON.stringify() to your function result
  // and writes it to STDOUT
  return {
    operations: [{
      hide: {
        paymentMethodId: myPaymentMethod.id
      }
    }]
  };
};