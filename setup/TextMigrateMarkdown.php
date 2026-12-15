<?php

/**
 * @license LGPLv3, https://opensource.org/licenses/LGPL-3.0
 * @copyright Aimeos (aimeos.org), 2026
 */


namespace Aimeos\Upscheme\Task;


class TextMigrateMarkdown extends Base
{
	public function after() : array
	{
		return ['Text'];
	}


	public function up()
	{
		$db = $this->db( 'db-text' );

		if( !$db->hasTable( 'mshop_text' ) ) {
			return;
		}

		$types = array_values( (array) $this->context()->config()->get( 'mshop/text/manager/markdown/types', [] ) );

		$this->info( 'Migrate HTML texts to Markdown in mshop_text', 'vv' );

		$db2 = $this->db( 'db-text', true );

		foreach( $types as $type )
		{
			$result = $db->stmt()->select( 'id', 'content' )->from( 'mshop_text' )
				->where( $db->qi( 'type' ) . ' = ? AND ' . $db->qi( 'content' ) . ' LIKE \'%<%\'' )
				->setParameter( 0, $type )
				->executeQuery();

			while( $row = $result->fetchAssociative() )
			{
				if( \Aimeos\MShop\Text\Markdown::hasHtml( (string) $row['content'] ) )
				{
					$content = \Aimeos\MShop\Text\Markdown::fromHtml( (string) $row['content'] );
					$db2->update( 'mshop_text', ['content' => $content], ['id' => $row['id']] );
				}
			}
		}

		$db2->close();
	}
}
