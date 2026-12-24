<?php

declare(strict_types=1);

namespace app\tests\acceptance;

use app\tests\support\AcceptanceTester;

/**
 * Acceptance tests for the site pages through the request pipeline: the verb constraint of the contact form, and the
 * account pages that the application does not have.
 */
final class SiteAccessCest
{
    public function accountPagesDoNotExist(AcceptanceTester $I): void
    {
        $I->amOnPage('/user/login');
        $I->seeResponseCodeIs(404);
    }

    public function homePageAnswers(AcceptanceTester $I): void
    {
        $I->amOnPage('/');
        $I->seeResponseCodeIs(200);
        $I->see('Home page.');
    }

    public function unsupportedVerbIsRejectedOnContact(AcceptanceTester $I): void
    {
        $I->sendAjaxRequest('PUT', '/site/contact');
        $I->seeResponseCodeIs(405);
    }
}
