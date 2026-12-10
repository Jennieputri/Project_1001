import * as datepickerModule from 'air-datepicker';
import * as localeModule from 'air-datepicker/locale/id';

const unwrap = (module) => module.default?.default ?? module.default;
const AirDatepicker = unwrap(datepickerModule);
const EARLIEST_DATE = new Date(2020, 0, 1);

export const toIsoDate = (date) => date.toLocaleDateString('sv-SE');

export function daysUntilToday(dayCount)
{
    const from = new Date();
    from.setDate(from.getDate() - dayCount + 1);

    return [from, new Date()];
}

export function createDateRange(input, { initial, onChange })
{
    const picker = new AirDatepicker(input, {
        locale: unwrap(localeModule),
        range: true,
        autoClose: true,
        isMobile: matchMedia('(max-width: 39.99rem)').matches,
        minDate: EARLIEST_DATE,
        maxDate: new Date(),
        dateFormat: 'd MMM yyyy',
        multipleDatesSeparator: ' sampai ',
        onHide(isFinished)
        {
            if (isFinished && picker.selectedDates.length > 0)
            {
                onChange(picker.selectedDates[0], picker.selectedDates.at(-1));
            }
        },
    });

    const select = (dates) =>
    {
        picker.clear({ silent: true });
        picker.selectDate(dates, { silent: true });
    };

    select(initial);

    return { select };
}
