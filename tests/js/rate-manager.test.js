import jQuery from 'jquery';
import { ModalManager } from '../../src/ts/modules/modal-manager';
import { RateManager } from '../../src/ts/modules/rate-manager';

afterEach(() => jest.restoreAllMocks());

function renderRates(distances) {
  const rows = distances.map(
    (distance, index) => `
    <tr>
      <td class="wcsdm-col--row_number"></td>
      <td class="wcsdm-col--order" hidden>
        <div class="wcsdm-rate-order" hidden>
          <button type="button" class="wcsdm-rate-action--move-up" disabled></button>
          <button type="button" class="wcsdm-rate-action--move-down" disabled></button>
        </div>
      </td>
      <td>
        <input type="hidden" name="rate[]" value="${index}">
        <button type="button" class="wcsdm-rate-action--delete">Delete</button>
        <input type="hidden" data-key="max_distance" value="${distance}">
      </td>
    </tr>`,
  );
  document.body.innerHTML = `
    <form><table id="wcsdm-table--table_rates--dummy">
      <thead><tr>
        <td class="wcsdm-col">#</td>
        <th class="wcsdm-col wcsdm-col--order" hidden>Order</th>
        <td class="wcsdm-col">Max Distance</td>
      </tr></thead>
      <tbody>${rows.join('')}</tbody>
      <tfoot><tr><td></td></tr></tfoot>
    </table></form>`;
  new RateManager().init();
  return document.querySelector('table');
}

function submittedRates() {
  return new FormData(document.querySelector('form')).getAll('rate[]');
}

test.each([[], [10], [100, 10], ['', '']].map((distances) => [distances]))(
  'hides Order without a valid tie (%j)',
  (distances) => {
    const table = renderRates(distances);
    expect(table.querySelector('.wcsdm-col--order:not([hidden])')).toBeNull();
    expect(table.tFoot.rows[0].cells[0].colSpan).toBe(2);
  },
);

test('sorts matching distances together and confines each control to its group', () => {
  const table = renderRates([30, 10, '', '30.0', 20, 10]);
  expect(submittedRates()).toEqual(['2', '1', '5', '4', '0', '3']);
  expect(table.tHead.querySelector('th').hidden).toBe(false);
  expect(table.tFoot.rows[0].cells[0].colSpan).toBe(3);
  const controls = Array.from(table.querySelectorAll('.wcsdm-rate-order'));
  expect(controls.map((group) => group.hidden)).toEqual([
    true,
    false,
    false,
    true,
    false,
    false,
  ]);
  for (const group of [1, 4]) {
    expect(controls[group].firstElementChild.disabled).toBe(true);
    expect(controls[group].lastElementChild.disabled).toBe(false);
    expect(controls[group + 1].firstElementChild.disabled).toBe(false);
    expect(controls[group + 1].lastElementChild.disabled).toBe(true);
  }
});

test('moving a rate updates submitted order, row numbers and keyboard focus', () => {
  const table = renderRates([10, 30, 30, 30, 50]);
  const middle = table.tBodies[0].rows[2];
  const [up, down] = middle.querySelectorAll('.wcsdm-rate-order button');
  up.click();
  expect(submittedRates()).toEqual(['0', '2', '1', '3', '4']);
  expect(middle.cells[0].textContent).toBe('2');
  expect(up.disabled).toBe(true);
  expect(document.activeElement).toBe(down);
  down.click();
  expect(submittedRates()).toEqual(['0', '1', '2', '3', '4']);
  expect(middle.cells[0].textContent).toBe('3');
});

test('deleting the last tie hides Order and restores the footer width', () => {
  const table = renderRates([10, 30, 30]);
  jest.spyOn(ModalManager.prototype, 'closeModal').mockImplementation(() => {});
  jest
    .spyOn(ModalManager.prototype, 'renderModal')
    .mockImplementationOnce((_template, _data, onConfirm) => onConfirm());
  expect(table.tHead.querySelector('th').hidden).toBe(false);
  table.tBodies[0].rows[1].querySelector('.wcsdm-rate-action--delete').click();
  expect(submittedRates()).toEqual(['0', '2']);
  expect(table.querySelector('.wcsdm-col--order:not([hidden])')).toBeNull();
  expect(table.tFoot.rows[0].cells[0].colSpan).toBe(2);
  expect(table.tBodies[0].rows[1].cells[0].textContent).toBe('2');
});

test('shows the selected unit in rate headings and newly opened editors', () => {
  document.body.innerHTML = `
    <select id="woocommerce_wcsdm_distance_unit">
      <option value="km">Kilometers</option><option value="mi">Miles</option>
    </select>
    <table id="wcsdm-table--table_rates--dummy">
      <thead><tr>
        <td class="wcsdm-col--max_distance"><span class="label-text">Max Distance</span></td>
        <td class="wcsdm-col--rate_class_0"><span class="label-text">Rate per Unit</span></td>
      </tr></thead>
      <tfoot><tr><td><button class="wcsdm-rate-action--add" data-fields="{}">Add</button></td></tr></tfoot>
    </table>`;
  const $modal = jQuery(`<div>
    <label for="woocommerce_wcsdm_fake--field--max_distance">Max Distance</label>
    <label for="woocommerce_wcsdm_fake--field--rate_class_7">Express</label>
  </div>`);
  jest.spyOn(ModalManager.prototype, 'renderModal').mockReturnValue($modal);
  new RateManager().init();
  expect(jQuery('.label-text').first().text()).toBe('Max Distance (km)');
  jQuery('select').val('mi').trigger('change');
  expect(jQuery('.label-text').first().text()).toBe('Max Distance (mi)');
  expect(jQuery('.label-text').last().text()).toBe('Rate per Unit (mi)');
  jQuery('.wcsdm-rate-action--add').trigger('click');
  expect($modal.find('label').first().text()).toBe('Max Distance (mi)');
  expect($modal.find('label').last().text()).toBe('Express (mi)');
});
