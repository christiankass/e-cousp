<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

namespace paygw_ecousp\output;

use core_payment\helper;
use paygw_ecousp\gateway;
use paygw_ecousp\provider\base as provider;

/**
 * Data of the checkout page.
 *
 * @package    paygw_ecousp
 * @copyright  2026 COUSP RDC
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class checkout_page {
    /** @var \core_payment\local\entities\payable What is paid for. */
    protected $payable;

    /** @var array Gateway configuration of the payment account. */
    protected array $config;

    /** @var \stdClass|null Course bought, for course enrolment fees. */
    protected ?\stdClass $course = null;

    /**
     * Constructor.
     *
     * @param string $component
     * @param string $paymentarea
     * @param int $itemid
     * @param string $description Description given by the component.
     */
    public function __construct(
        /** @var string Component that sells the item. */
        protected string $component,
        /** @var string Payment area. */
        protected string $paymentarea,
        /** @var int Item. */
        protected int $itemid,
        /** @var string Description given by the component. */
        protected string $description
    ) {
        global $DB;
        $this->payable = helper::get_payable($component, $paymentarea, $itemid);
        $this->config = helper::get_gateway_configuration($component, $paymentarea, $itemid, 'ecousp');
        if ($component === 'enrol_fee' && $paymentarea === 'fee') {
            $courseid = $DB->get_field('enrol', 'courseid', ['id' => $itemid, 'enrol' => 'fee']);
            $this->course = $courseid ? get_course($courseid) : null;
        }
    }

    /**
     * Methods offered to the payer.
     *
     * @return string[]
     */
    public function get_methods(): array {
        return gateway::enabled_methods($this->config);
    }

    /**
     * Name of what is bought.
     *
     * @return string
     */
    public function get_title(): string {
        if ($this->course) {
            return format_string($this->course->fullname, true, ['context' => \context_course::instance($this->course->id)]);
        }
        return $this->description !== '' ? $this->description : get_string('checkout_item', 'paygw_ecousp');
    }

    /**
     * Template data.
     *
     * @param string $method Method chosen (when the form is shown again).
     * @param string $phone Number typed.
     * @param array $errors Errors by field.
     * @return array
     */
    public function export(string $method, string $phone, array $errors): array {
        global $USER;
        $methods = $this->get_methods();
        if (!in_array($method, $methods, true)) {
            $method = reset($methods);
        }
        $currency = $this->payable->get_currency();
        $amount = helper::get_rounded_cost($this->payable->get_amount(), $currency, helper::get_gateway_surcharge('ecousp'));
        $price = helper::get_cost_as_string($this->payable->get_amount(), $currency);
        $total = helper::get_cost_as_string($amount, $currency);

        $options = [];
        foreach ($methods as $key) {
            $options[] = [
                'key' => $key,
                'label' => get_string('method_' . $key, 'paygw_ecousp'),
                'hint' => get_string('method_' . $key . '_hint', 'paygw_ecousp'),
                'checked' => $key === $method,
                'ismobile' => in_array($key, gateway::MOBILE_METHODS, true),
            ];
        }

        $image = false;
        $backurl = helper::get_success_url($this->component, $this->paymentarea, $this->itemid);
        if ($this->course) {
            $image = \core_course\external\course_summary_exporter::get_course_image($this->course) ?: false;
            // The e-COUSP course page when the catalogue is installed, Moodle's otherwise.
            $backurl = \core_component::get_component_directory('local_ecousp')
                ? new \moodle_url('/local/ecousp/course.php', ['id' => $this->course->id])
                : new \moodle_url('/course/view.php', ['id' => $this->course->id]);
        }

        $istest = provider::for_config($this->config)->is_test();
        return [
            'actionurl' => (new \moodle_url('/payment/gateway/ecousp/checkout.php'))->out(false),
            'sesskey' => sesskey(),
            'component' => $this->component,
            'paymentarea' => $this->paymentarea,
            'itemid' => $this->itemid,
            'description' => $this->description,
            'title' => $this->get_title(),
            'image' => $image,
            'price' => $price,
            'total' => $total,
            'hassurcharge' => $price !== $total,
            'surcharge' => helper::get_gateway_surcharge('ecousp') . ' %',
            'methods' => $options,
            'hasmobile' => (bool) array_intersect($methods, gateway::MOBILE_METHODS),
            'phone' => $phone,
            'email' => $USER->email,
            'errormethod' => $errors['method'] ?? false,
            'errorphone' => $errors['phone'] ?? false,
            'errorform' => $errors['form'] ?? false,
            'istest' => $istest,
            'backurl' => $backurl->out(false),
        ];
    }
}
