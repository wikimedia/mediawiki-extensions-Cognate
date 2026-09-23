<?php

namespace Cognate;

use Cognate\HookHandler\CognatePageHookHandler;
use Cognate\HookHandler\CognateParseHookHandler;
use MediaWiki\Config\Config;
use MediaWiki\Content\Content;
use MediaWiki\Content\Hook\ContentAlterParserOutputHook;
use MediaWiki\Deferred\DeferrableUpdate;
use MediaWiki\Hook\PageMoveCompleteHook;
use MediaWiki\Linker\LinkTarget;
use MediaWiki\Page\Hook\ArticleUndeleteHook;
use MediaWiki\Page\Hook\WikiPageDeletionUpdatesHook;
use MediaWiki\Page\WikiPage;
use MediaWiki\Parser\ParserOutput;
use MediaWiki\Revision\RevisionRecord;
use MediaWiki\Storage\EditResult;
use MediaWiki\Storage\Hook\PageSaveCompleteHook;
use MediaWiki\Title\Title;
use MediaWiki\User\UserIdentity;

/**
 * @license GPL-2.0-or-later
 * @author Gabriel Birke < gabriel.birke@wikimedia.de >
 * @author Addshore
 */
class CognateHooks implements
	PageSaveCompleteHook,
	PageMoveCompleteHook,
	ContentAlterParserOutputHook,
	WikiPageDeletionUpdatesHook,
	ArticleUndeleteHook
{

	public function __construct(
		private readonly Config $config,
		private readonly CognatePageHookHandler $pageHookHandler,
		private readonly CognateRepo $repo,
	) {
	}

	/**
	 * @param WikiPage $wikiPage
	 * @param UserIdentity $userIdentity
	 * @param string $summary
	 * @param int $flags
	 * @param RevisionRecord $revisionRecord
	 * @param EditResult $editResult unused
	 */
	public function onPageSaveComplete(
		$wikiPage,
		$userIdentity,
		$summary,
		$flags,
		$revisionRecord,
		$editResult
	) {
		$this->pageHookHandler->onPageContentSaveComplete(
			$wikiPage->getTitle(),
			$revisionRecord
		);
	}

	/**
	 * @param WikiPage $page
	 * @param Content|null $content
	 * @param DeferrableUpdate[] &$updates
	 */
	public function onWikiPageDeletionUpdates(
		$page,
		$content,
		&$updates
	) {
		$this->pageHookHandler->onWikiPageDeletionUpdates( $page->getTitle(), $updates );
	}

	/**
	 * @param Title $title
	 * @param bool $create
	 * @param string $comment
	 * @param int $oldPageId
	 * @param array $restoredPages
	 */
	public function onArticleUndelete(
		$title,
		$create,
		$comment,
		$oldPageId,
		$restoredPages
	) {
		$this->pageHookHandler->onArticleUndelete( $title );
	}

	/**
	 * @param LinkTarget $title
	 * @param LinkTarget $newTitle
	 * @param UserIdentity $userIdentity
	 * @param int $oldid
	 * @param int $newid
	 * @param string $reason
	 * @param RevisionRecord $nullRevisionRecord
	 */
	public function onPageMoveComplete(
		$title,
		$newTitle,
		$userIdentity,
		$oldid,
		$newid,
		$reason,
		$nullRevisionRecord
	) {
		$this->pageHookHandler->onTitleMoveComplete( $title, $newTitle );
	}

	/**
	 * @param Content $content
	 * @param Title $title
	 * @param ParserOutput $parserOutput
	 */
	public function onContentAlterParserOutput(
		$content,
		$title,
		$parserOutput
	) {
		// this hook tries to access repo SiteLinkTable
		// it interferes with any test that parses something, like a page or a message
		if ( defined( 'MW_PHPUNIT_TEST' ) ) {
			return;
		}

		$handler = new CognateParseHookHandler(
			$this->repo,
			$this->config->get( 'CognateNamespaces' ),
			$this->config->get( 'DBname' )
		);
		$handler->doContentAlterParserOutput( $title, $parserOutput );
	}
}
