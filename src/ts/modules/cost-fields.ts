import jQuery from "jquery";

export function initCostFields($modal?: JQuery): void {
	const prefix = $modal
		? "woocommerce_wcsdm_fake--field--"
		: "woocommerce_wcsdm_";

	for (const field of ["surcharge", "discount"]) {
		const $type = jQuery(`#${prefix}${field}_type`, $modal);
		const $amountRow = jQuery(`#${prefix}${field}`, $modal).closest("tr");
		const update = (): void => {
			$amountRow.toggleClass("wcsdm-hidden", $type.val() === "none");
		};

		$type.on("change", update);
		update();
	}
}
