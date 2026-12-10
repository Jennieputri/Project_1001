import { find, findAll } from './dom';

function describeField(field, message)
{
    const errorId = field.dataset.error ?? `${field.name}-error`;
    const errorNode = document.getElementById(errorId);

    if (errorNode)
    {
        errorNode.textContent = message;
    }

    field.setAttribute('aria-invalid', message ? 'true' : 'false');

    if (message)
    {
        field.setAttribute('aria-describedby', errorId);
    }
    else
    {
        field.removeAttribute('aria-describedby');
    }
}

export function clearErrors(form)
{
    findAll('[name]', form).forEach((field) => describeField(field, ''));
    const formError = find('[data-form-error]', form);

    if (formError)
    {
        formError.textContent = '';
    }
}

export function showErrors(form, failure)
{
    const invalidFields = Object.entries(failure.errors)
        .map(([name, messages]) => [form.elements[name], messages[0]])
        .map(([field, message]) => [field instanceof RadioNodeList ? field[0] : field, message])
        .filter(([field]) => field);

    invalidFields.forEach(([field, message]) => describeField(field, message));

    if (invalidFields.length > 0)
    {
        invalidFields[0][0].focus();

        return;
    }

    const formError = find('[data-form-error]', form) ?? find('.field-error', form);
    formError.textContent = failure.message;
}

export function handleSubmit(form, submit)
{
    const submitButton = find('[type="submit"]', form);

    findAll('[name]', form).forEach((field) => field.addEventListener('input', () => describeField(field, '')));
    form.addEventListener('submit', async (event) =>
    {
        event.preventDefault();

        if (submitButton.getAttribute('aria-busy') === 'true')
        {
            return;
        }

        clearErrors(form);
        submitButton.setAttribute('aria-busy', 'true');

        try
        {
            await submit(Object.fromEntries(new FormData(form)));
        }
        catch (failure)
        {
            showErrors(form, failure);
        }
        finally
        {
            submitButton.removeAttribute('aria-busy');
        }
    });
}
