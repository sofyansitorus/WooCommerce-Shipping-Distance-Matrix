import jQuery from 'jquery';
import { initCostFields } from '../../src/ts/modules/cost-fields';

function renderFields(prefix) {
  const form = document.createElement('form');
  form.innerHTML = `<table>${['surcharge', 'discount']
    .map(
      (field) => `
    <tr><td><select id="${prefix}${field}_type">
      <option value="none">None</option>
      <option value="fixed">Fixed</option>
      <option value="percentage">Percentage</option>
      <option value="inherit">Inherit</option>
    </select></td></tr>
    <tr><td><input id="${prefix}${field}" name="${field}" value="12"></td></tr>
  `,
    )
    .join('')}</table>`;
  document.body.append(form);
  return form;
}

afterEach(() => {
  jQuery(document.body).empty();
});

function hidden(form, field) {
  return form.elements[field].closest('tr').classList.contains('wcsdm-hidden');
}

test.each(['surcharge', 'discount'])(
  '%s follows its own type and retains hidden amounts',
  (field) => {
    const settings = renderFields('woocommerce_wcsdm_');
    const other = field === 'surcharge' ? 'discount' : 'surcharge';
    const type = jQuery(`#woocommerce_wcsdm_${field}_type`).val('percentage');
    const changed = jest.fn();
    type.on('change', changed);
    initCostFields();

    expect(changed).not.toHaveBeenCalled();
    expect(hidden(settings, field)).toBe(false);
    expect(hidden(settings, other)).toBe(true);
    type.val('none').trigger('change');
    expect(hidden(settings, field)).toBe(true);
    expect(new FormData(settings).get(field)).toBe('12');
    type.val('fixed').trigger('change');
    expect(hidden(settings, field)).toBe(false);
    expect(hidden(settings, other)).toBe(true);
  },
);

test('a newly opened rate uses its saved types independently of global settings', () => {
  const settings = renderFields('woocommerce_wcsdm_');
  initCostFields();
  const rate = renderFields('woocommerce_wcsdm_fake--field--');
  const type = jQuery('#woocommerce_wcsdm_fake--field--surcharge_type');
  jQuery('#woocommerce_wcsdm_fake--field--discount_type').val('inherit');
  initCostFields(jQuery(rate));

  expect(hidden(rate, 'surcharge')).toBe(true);
  expect(hidden(rate, 'discount')).toBe(false);
  type.val('percentage').trigger('change');
  expect(hidden(rate, 'surcharge')).toBe(false);
  expect(hidden(settings, 'surcharge')).toBe(true);
  expect(hidden(settings, 'discount')).toBe(true);
});
