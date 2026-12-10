import $ from 'jquery';
import { find } from './dom';

const RELOAD_MARK = 'reloaded-after-expiry';
const metaContent = (name) => find(`meta[name="${name}"]`)?.content ?? '';

$.ajaxSetup({
    headers: {
        'X-CSRF-TOKEN': metaContent('csrf-token'),
        'X-Page-Token': metaContent('page-token'),
        Accept: 'application/json',
    },
    timeout: 15000,
});

function reloadExpiredPage()
{
    const lastReload = Number(sessionStorage.getItem(RELOAD_MARK) ?? 0);

    if (Date.now() - lastReload > 10000)
    {
        sessionStorage.setItem(RELOAD_MARK, String(Date.now()));
        location.reload();
    }
}

function describeFailure(response)
{
    const body = response.responseJSON ?? {};

    if (response.status === 0)
    {
        return { status: 0, message: 'Koneksi terputus. Cek jaringanmu lalu coba lagi.', errors: {} };
    }

    return {
        status: response.status,
        message: body.message ?? 'Ada gangguan di server. Coba lagi sebentar lagi.',
        errors: body.errors ?? {},
        redirect: body.redirect,
    };
}

export async function request(method, url, data)
{
    const isRead = method === 'GET';

    try
    {
        return await $.ajax({
            method,
            url,
            data: isRead ? data : JSON.stringify(data ?? {}),
            contentType: isRead ? undefined : 'application/json',
            dataType: 'json',
        });
    }
    catch (response)
    {
        const failure = describeFailure(response);

        if (failure.status === 419)
        {
            reloadExpiredPage();
        }
        else if (failure.status === 401)
        {
            location.assign(failure.redirect ?? '/admin/login');
        }

        throw failure;
    }
}

export function poll(task, intervalMs)
{
    let timer = null;
    let isStopped = false;

    async function run()
    {
        if (!document.hidden)
        {
            try
            {
                await task();
            }
            catch (failure)
            {
                if (failure instanceof Error)
                {
                    console.error(failure);
                }
            }
        }

        if (!isStopped)
        {
            timer = setTimeout(run, intervalMs);
        }
    }

    document.addEventListener('visibilitychange', () =>
    {
        if (!document.hidden && !isStopped)
        {
            clearTimeout(timer);
            run();
        }
    });
    run();

    return () =>
    {
        isStopped = true;
        clearTimeout(timer);
    };
}
