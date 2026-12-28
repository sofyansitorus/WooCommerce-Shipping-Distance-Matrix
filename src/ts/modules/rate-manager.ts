import { CONSTANTS } from "./constants";
import { ModalManager } from "./modal-manager";
import jQuery from "jquery";

interface FormEntry {
	name: string;
	value: string;
}

interface FieldData {
	field: string;
	value: string;
}

interface Fields {
	[key: string]: FieldData;
}

export class RateManager {
	private readonly modalManager = new ModalManager();
	private readonly $table = jQuery("#wcsdm-table--table_rates--dummy");

	init(): void {
		this.updateRows();

		this.$table
			.on("click", ".wcsdm-rate-action--add", (event) =>
				this.handleAddRateClick(event),
			)
			.on("click", ".wcsdm-rate-action--edit", (event) =>
				this.handleEditRateClick(event),
			)
			.on("click", ".wcsdm-rate-action--delete", (event) =>
				this.handleDeleteRateClick(event),
			)
			.on("click", ".wcsdm-rate-action--move-up", (event) =>
				this.handleMoveRateClick(event, "up"),
			)
			.on("click", ".wcsdm-rate-action--move-down", (event) =>
				this.handleMoveRateClick(event, "down"),
			);
	}

	private handleMoveRateClick(
		event: JQuery.ClickEvent,
		direction: "up" | "down",
	): void {
		const $button = jQuery(event.currentTarget);
		if ($button.prop("disabled")) {
			return;
		}

		const $row = $button.closest("tr");
		if (direction === "up") {
			$row.insertBefore($row.prev());
		} else {
			$row.insertAfter($row.next());
		}

		this.updateRows();
		const $focus = $button.prop("disabled")
			? $row.find(".wcsdm-rate-order button:enabled")
			: $button;
		$focus.trigger("focus");
	}

	private updateRows(): void {
		const $body = this.$table.find("tbody");
		const rows = $body
			.children("tr")
			.toArray()
			.map((row) => {
				const $row = jQuery(row);
				const value = $row.find("input[data-key='max_distance']").val();
				return { $row, distance: Number(value) || 0 };
			});

		// Stable sorting preserves manual priority within each distance group.
		if (
			rows.some(({ distance }, i) => i > 0 && distance < rows[i - 1].distance)
		) {
			rows.sort((a, b) => a.distance - b.distance);
			$body.append(rows.map(({ $row }) => $row[0]));
		}

		let showOrder = false;
		rows.forEach(({ $row, distance }, index) => {
			const canMoveUp = distance > 0 && distance === rows[index - 1]?.distance;
			const canMoveDown =
				distance > 0 && distance === rows[index + 1]?.distance;
			const hasTie = canMoveUp || canMoveDown;

			showOrder ||= hasTie;
			$row.find(".wcsdm-col--row_number").text(String(index + 1));
			$row.find(".wcsdm-rate-order").prop("hidden", !hasTie);
			$row.find(".wcsdm-rate-action--move-up").prop("disabled", !canMoveUp);
			$row.find(".wcsdm-rate-action--move-down").prop("disabled", !canMoveDown);
		});

		this.$table.find(".wcsdm-col--order").prop("hidden", !showOrder);
		const columnCount = this.$table.find(
			"thead .wcsdm-col:not([hidden])",
		).length;
		this.$table.find("tfoot td").prop("colSpan", columnCount);
	}

	private handleAddRateClick(event: JQuery.ClickEvent): void {
		event.preventDefault();
		event.stopPropagation();

		const $button = jQuery(event.currentTarget);
		const title = $button.attr("title");
		const fields = $button.data("fields") as Fields;

		// Ensure modalData is a complete object
		const modalData = {
			title,
			fields,
		};

		const $modal = this.modalManager.renderModal(
			CONSTANTS.TEMPLATES.ADD_RATE,
			modalData,
			($modal) => this.handleAddRateConfirm($modal),
		);

		if ($modal) {
			Object.entries(fields).forEach(([key, fieldData]) => {
				const $field = $modal.find(`#woocommerce_wcsdm_fake--field--${key}`);

				if ($field.length) {
					$field.val(fieldData.value).trigger("change");
				}
			});
		}
	}

	private handleAddRateConfirm(
		$modal: JQuery,
		rowIndex: number | null = null,
	): void {
		const $tableRateBody = this.$table.find("tbody");
		const $form = $modal.find("form");
		const formEntries = $form.serializeArray() as FormEntry[];

		const templateData = {
			dummy: {} as { [key: string]: string },
			hidden: {} as { [key: string]: string },
		};

		formEntries.forEach((formEntry) => {
			const $field = jQuery("#" + formEntry.name);
			const fieldKey = $field.data("key");
			const rateContext = $field.data("rate_context");

			if (Array.isArray(rateContext) && rateContext.includes("dummy")) {
				templateData.dummy[fieldKey] = this.generateDummyText(
					$field,
					formEntry.value,
				);
			}

			if (Array.isArray(rateContext) && rateContext.includes("hidden")) {
				templateData.hidden[fieldKey] = formEntry.value;
			}
		});

		const template = wp.template("wcsdm-dummy-row");
		const html = template(templateData);

		if (rowIndex === null) {
			jQuery(html).appendTo($tableRateBody);
		} else {
			$tableRateBody.children("tr").eq(rowIndex).replaceWith(html);
		}

		this.updateRows();

		this.modalManager.closeModal();
	}

	private handleEditRateClick(event: JQuery.ClickEvent): void {
		event.preventDefault();
		event.stopPropagation();

		const $button = jQuery(event.currentTarget);
		const title = $button.attr("title");
		const $row = $button.closest("tr");
		const rowIndex = $row.index();

		const fields = $row
			.find("input")
			.toArray()
			.reduce<Fields>((acc, input) => {
				const $input = jQuery(input);
				const key = $input.data("key");

				if (key) {
					acc[key] = {
						field: $input.data("field"),
						value: $input.val() as string,
					};
				}

				return acc;
			}, {});

		// Ensure modalData is a complete object
		const modalData = {
			title,
			fields,
		};

		const $modal = this.modalManager.renderModal(
			CONSTANTS.TEMPLATES.ADD_RATE,
			modalData,
			($modal) => this.handleAddRateConfirm($modal, rowIndex),
		);

		if ($modal) {
			Object.entries(fields).forEach(([key, fieldData]) => {
				const $field = $modal.find(`#woocommerce_wcsdm_fake--field--${key}`);

				if ($field.length) {
					$field.val(fieldData.value).trigger("change");
				}
			});
		}
	}

	private handleDeleteRateClick(event: JQuery.ClickEvent): void {
		event.preventDefault();
		event.stopPropagation();

		const $button = jQuery(event.currentTarget);
		const modalTitle = $button.attr("title");
		const rowNumber = $button.closest("tr").index() + 1;

		const modalData = {
			title: modalTitle,
			rowNumber: rowNumber,
		};

		this.modalManager.renderModal(
			CONSTANTS.TEMPLATES.DELETE_RATE,
			modalData,
			() => this.handleDeleteRateConfirm($button),
		);
	}

	private handleDeleteRateConfirm($button: JQuery): void {
		$button.closest("tr").remove();
		this.modalManager.closeModal();
		this.updateRows();
	}

	private generateDummyText($field: JQuery, value: string): string {
		const options = $field.data("options") || {};
		return options?.[value] ?? value;
	}
}
