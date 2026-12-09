# ファイナンシャルプランナー事務所 Webシステム

PHP 8.x + SQLite で動作する、ファイナンシャルプランナー事務所向けWebシステムです。GitHubをソースコード管理・変更履歴・自動検査の中心にし、実際のWeb実行はPHP対応レンタルサーバーまたは自社サーバーで行います。

> **重要:** GitHub PagesはPHPを実行できません。このリポジトリをGitHub Pagesに公開しても、相談受付・ログイン・予約・顧客管理・SQLite保存は動作しません。

## 機能

- 事務所案内、サービス、料金、相談の流れ、FAQ、問い合わせ等の公開ページ
- PHPによる相談受付とSQLite保存
- 管理者ログイン、相談案件管理、CSV出力
- 予約枠管理、顧客マイページ、顧客招待、メッセージ
- ライフプラン試算、比較、相談報告書
- 担当者管理、期限管理、バックアップ出力、監査ログ

## 動作要件

- PHP 8.2以上（GitHub Actionsでは PHP 8.2 / 8.3 / 8.4 を検査）
- PDO_SQLite / SQLite3 / mbstring
- Apache等のPHP対応Webサーバー
- HTTPS（本番運用では必須）

## GitHubへの登録

1. GitHubで新しい**Private repository**を作成します。例: `fp-office-system`。
2. このフォルダーの内容をリポジトリのルートに登録します（`index.html` と `setup.php` が最上位にある状態）。
3. `main` ブランチへ push します。
4. `Actions` タブで `PHP checks` が成功することを確認します。

GitHub上ではソースコードを管理します。顧客情報を含むDBや実運用設定は絶対にコミットしないでください。

## ローカルWindows / XAMPP

1. XAMPPを導入し、Apacheを起動します。
2. リポジトリの内容を `C:\xampp\htdocs\fp-office-system\` に配置します。
3. `C:\xampp\php\php.ini` で次の拡張を有効にします（行頭の `;` を外す）。
   - `extension=pdo_sqlite`
   - `extension=sqlite3`
   - `extension=mbstring`
4. Apacheを再起動します。
5. `http://localhost/fp-office-system/setup.php` を開き、管理者を初期登録します。
6. `http://localhost/fp-office-system/` で公開ページ、`login.php` で管理画面を確認します。

初回セットアップ後は `setup.php` を削除するか、Webサーバー側でアクセスを禁止してください。実データを入れる前に、テスト用の架空データで各機能を確認します。

## 本番PHPサーバーへの配置

- PHPと上記3拡張に対応するサーバーを用意します。
- HTTPSを有効化し、ドメイン・タイムゾーン・メール配送設定を行います。
- このリポジトリのアプリケーションファイルをドキュメントルートへ配置します。
- `config.example.php` を参考に、サーバー上で `config.php` を作成し、実際のメールアドレス等を設定します。`config.php` はGitHubへ登録しません。
- `data/` がPHP実行ユーザーから書き込み可能で、外部から直接アクセスできないことを確認します。
- `setup.php` は管理者初期登録後に削除またはアクセス禁止にします。
- メール送信はサーバーの `mail()` / SMTP環境に依存します。設定後にテスト送信・到達確認が必要です。

## GitHub Actionsによる自動検査

`.github/workflows/php-check.yml` は push / pull request ごとに PHP 8.2 / 8.3 / 8.4 の構文検査とリポジトリ安全性検査を実行します。`tests/static-checks.sh` は必須ファイル、`.gitignore`、`data/.htaccess`、誤った秘密情報登録の兆候を確認します。これは静的検査であり、実際のDB接続や画面操作のE2Eテストではありません。

## FTPS自動デプロイ（任意）

`.github/workflows/deploy-ftps.yml` は手動実行専用です。利用する場合はGitHubリポジトリの `Settings > Secrets and variables > Actions` に次のSecretsを登録します。

- `FTP_SERVER`: サーバー名
- `FTP_USERNAME`: FTP/FTPSユーザー名
- `FTP_PASSWORD`: FTP/FTPSパスワード
- `FTP_SERVER_DIR`: 配置先ディレクトリ（末尾 `/` を付ける）

サーバーがFTPSに対応していることを確認し、GitHubの `Settings > Environments` で `production` に承認者や main ブランチ制限を設定してから実行します。デプロイは main ブランチからの手動実行に限定し、必須Secretsの未設定を事前検査します。DB、`config.php`、`.env`、ログ、`setup.php` はデプロイ対象から除外しています。一方、`data/.htaccess` と `data/index.html` は配置し、DBファイルだけを除外します。初回セットアップ時は `setup.php` をFTPS等で一時的に手動配置して管理者を作成し、直ちに削除してください。自動デプロイでは `setup.php` を再配置しません。初回は必ずステージング環境で試し、サーバー側の既存ファイル・配置先・バックアップを確認してください。SFTP専用サーバーではこのワークフローは使えません。

## 本番反映前の事前検査

サーバーへ配置した後、SSH等でプロジェクトのルートから `php tools/preflight.php` を実行します。PHP拡張、ローカル `config.php`、`data/` の書き込み権限、`data/.htaccess` の保護設定を確認します。設定値そのものは表示しません。すべて PASS になっても、HTTPS・初期設定ファイルのアクセス制限・実際の画面操作は別途確認してください。

## GitHub側の保護設定

- `Settings > Branches` で `main` のブランチ保護を設定し、Pull Request経由の変更と `PHP checks` の成功を必須にします。
- `Settings > Environments > production` で必要に応じて承認者を指定し、Deployment branchesを `main` に制限します。
- GitHub ActionsのSecretsにはFTPS接続情報だけを登録し、アプリの管理者パスワードや顧客データは登録しません。

## データとセキュリティ

- `data/` 内のSQLite DB、WAL/SHMファイル、バックアップはGitに登録しません。
- `config.php`、`.env`、パスワード、APIキー、顧客情報をコミットしません。
- リポジトリはPrivateにし、アクセス権を必要最小限にします。
- DBバックアップはGitHubへ push せず、アクセス制御された別の保管先に暗号化して保管します。
- 本番公開前に、HTTPS、MFA、ログイン試行制限、権限分離、監査ログ保全、バックアップ復元、個人情報保護方針・利用規約、脆弱性診断を確認します。

## 検証状況

このパッケージではPHP構文検査、静的リポジトリ検査、サーバー事前検査スクリプト、GitHub Actionsの設定を用意しています。作成時の実行環境ではPHP 8.4.24を確認しましたが、`pdo_sqlite` / `sqlite3` / `mbstring` が利用できませんでした。そのためSQLiteへの接続、ログイン、相談登録、予約競合、顧客データ分離、メール配送、Windows/XAMPPでのブラウザー動作は**未検証**です。GitHub Actionsでは必要拡張を含むPHP環境で構文検査しますが、実運用の動作保証にはなりません。


## V14: スタッフアカウントと権限分離

- 管理者は「スタッフアカウント」画面で、登録済み担当者に個別ログインを発行できます。
- 初回ログイン時は14文字以上のパスワード変更が必須です。
- スタッフは自分の担当名に割り当てられた案件だけを閲覧・更新できます。
- スタッフは管理者画面、顧客一覧、予約枠、アカウント管理、監査ログにはアクセスできません。
- スタッフのメモは管理者内部メモと分離して保存します。
- 同一ユーザー名のログイン失敗が15分内に5回に達すると15分間ロックします。
- 既存DBには起動時に必要なテーブル・列を追加します。必ず事前バックアップを取得してください。

スタッフログインURL: `/staff_login.php`。アカウント発行前に、管理者が `calendar.php` で担当者を登録してください。

**制限事項:** 本版はアプリケーション上の役割分離です。サーバー側の実動作、SQLite移行、同時アクセス、セキュリティ診断は未検証です。公開前にHTTPS、強固な管理者認証、定期バックアップ、個人情報保護方針の確認が必要です。


## V15 追加機能：業務レポート

- 管理者用 `operations_report.php` で受付期間を指定した集計を表示します。
- 受付総数、対応中、完了、取消、期限超過、完了率を集計します。
- 進捗別・担当者別の実績表と、今後7日以内の期限一覧を表示します。
- `operations_export.php` から担当者別集計をCSV出力できます。
- スタッフ画面に担当件数、完了件数、期限超過、7日以内期限のKPIを追加しました。

集計は受付日時を基準とし、期限超過は表示時点で判定します。担当者別完了率は、対象期間内に受付された案件の現在の状態を基にしています。
