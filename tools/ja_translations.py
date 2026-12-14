"""Japanese translations for resources/locales/ja/default.po.

Run:  python3 tools/ja_translations.py
It reads default.pot and writes ja/default.po. It fails if any message has no
translation, so a new __() string can never ship untranslated by accident.
"""
import re
import sys
from pathlib import Path

JA = {
    # Flash messages
    "Your comment has been posted.": "コメントを投稿しました。",
    "The comment could not be saved.": "コメントを保存できませんでした。",
    "Your comment has been deleted.": "コメントを削除しました。",
    "The comment could not be deleted.": "コメントを削除できませんでした。",
    "Your report has been submitted to your mentor.": "日報をメンターに提出しました。",
    "Your report has been saved as a draft.": "日報を下書きとして保存しました。",
    "The report could not be saved. Please check the form.": "日報を保存できませんでした。入力内容を確認してください。",
    "The report has been updated.": "日報を更新しました。",
    "The report could not be submitted.": "日報を提出できませんでした。",
    "The report has been marked as reviewed.": "日報を確認済みにしました。",
    "The report has been sent back for revision.": "日報を差し戻しました。",
    "The review could not be saved.": "レビューを保存できませんでした。",
    "The consult has been marked as resolved.": "相談を解決済みにしました。",
    "The consult could not be updated.": "相談を更新できませんでした。",
    "The draft has been deleted.": "下書きを削除しました。",
    "The draft could not be deleted.": "下書きを削除できませんでした。",
    "Invalid email or password.": "メールアドレスまたはパスワードが正しくありません。",
    "You have been logged out.": "ログアウトしました。",
    "The user has been created.": "ユーザーを作成しました。",
    "The user could not be saved. Please check the form.": "ユーザーを保存できませんでした。入力内容を確認してください。",
    "The user has been updated.": "ユーザーを更新しました。",
    "{0} has been activated.": "{0} さんを有効にしました。",
    "{0} has been deactivated.": "{0} さんを無効にしました。",
    "The user could not be updated.": "ユーザーを更新できませんでした。",
    # Status / priority / role
    "Draft": "下書き",
    "Submitted": "提出済み",
    "Needs revision": "要修正",
    "Reviewed": "確認済み",
    "Low": "低",
    "Normal": "中",
    "Urgent": "緊急",
    "Admin": "管理者",
    "Mentor": "メンター",
    "Intern": "インターン",
    # Validation
    "Please write a comment.": "コメントを入力してください。",
    "A comment can be at most 2000 characters.": "コメントは2000文字以内で入力してください。",
    "Please enter a valid date.": "正しい日付を入力してください。",
    "You cannot write a report for a future date.": "未来の日付の日報は作成できません。",
    "Please write what you did today (報告).": "今日の作業内容（報告）を入力してください。",
    "Please enter a number.": "数値を入力してください。",
    "Work hours must be between 0 and 24.": "作業時間は0〜24の範囲で入力してください。",
    "Please choose a valid priority.": "正しい優先度を選択してください。",
    "Condition must be between 1 and 5.": "体調は1〜5で選択してください。",
    "You already have a report for this date.": "この日付の日報はすでに存在します。",
    "Please choose a priority for your consult.": "相談の優先度を選択してください。",
    "Please enter a name.": "名前を入力してください。",
    "Please enter a valid email address.": "正しいメールアドレスを入力してください。",
    "Please enter a password.": "パスワードを入力してください。",
    "Password must be at least 8 characters.": "パスワードは8文字以上で入力してください。",
    "Please choose a valid role.": "正しい役割を選択してください。",
    "This email is already registered.": "このメールアドレスはすでに登録されています。",
    "Only interns can be assigned a mentor.": "メンターを設定できるのはインターンのみです。",
    "The selected user is not a mentor.": "選択したユーザーはメンターではありません。",
    "Please explain what needs to be revised.": "修正が必要な点を記入してください。",
    "This report has no consult.": "この日報には相談がありません。",
    "Only submitted reports can be reviewed.": "提出済みの日報のみレビューできます。",
    # Daily reports
    "New daily report": "新しい日報",
    "Edit daily report": "日報を編集",
    "Edit report for {0}": "{0} の日報を編集",
    "Daily reports": "日報",
    "My daily reports": "自分の日報",
    "Write today's report": "今日の日報を書く",
    "From": "開始日",
    "To": "終了日",
    "All": "すべて",
    "Status": "ステータス",
    "All interns": "すべてのインターン",
    "Keyword": "キーワード",
    "Open consults only": "未解決の相談のみ",
    "Search": "検索",
    "Reset": "リセット",
    "Date": "日付",
    "Report": "報告",
    "Consult": "相談",
    "Update": "連絡",
    "Hours": "時間",
    "Resolved": "解決済み",
    "Open": "未解決",
    "Page {{page}} of {{pages}}, {{count}} reports": "{{pages}}ページ中{{page}}ページ目（全{{count}}件）",
    "Daily report": "日報",
    "{0} h": "{0} 時間",
    "Condition {0}/5": "体調 {0}/5",
    "Edit": "編集",
    "Submit to mentor": "メンターに提出",
    "Delete": "削除",
    "Delete this draft?": "この下書きを削除しますか？",
    "Your mentor asked for changes. Read the comments below, edit the report and submit it again.":
        "メンターから修正依頼がありました。下のコメントを読み、日報を修正して再提出してください。",
    "Mark consult as resolved": "相談を解決済みにする",
    "Plan for tomorrow": "明日の予定",
    "Submitted {0}": "{0} に提出",
    "Reviewed by {0} on {1}": "{0} さんが {1} に確認",
    "Mentor review": "メンターレビュー",
    "Feedback (required when sending back)": "フィードバック（差し戻し時は必須）",
    "Approve": "承認",
    "Send back for revision": "差し戻す",
    "Comments": "コメント",
    "No comments yet.": "まだコメントはありません。",
    "Delete this comment?": "このコメントを削除しますか？",
    "Add a comment": "コメントを追加",
    "Post comment": "コメントする",
    "Comments open after you submit the report.": "日報を提出するとコメントできるようになります。",
    "Back to list": "一覧に戻る",
    "Work hours": "作業時間",
    "Condition (1 = bad, 5 = great)": "体調（1 = 悪い、5 = とても良い）",
    "What did you do today? Results and progress.": "今日やったこと、成果や進捗。",
    "Anything the team should know (optional).": "チームに伝えたいこと（任意）。",
    "A question or blocker you need help with (optional).": "困っていることや質問（任意）。",
    "Priority": "優先度",
    "(only if you wrote a consult)": "（相談を書いた場合のみ）",
    "Save draft": "下書き保存",
    "Save": "保存",
    "Cancel": "キャンセル",
    # Dashboard
    "Dashboard": "ダッシュボード",
    "Team overview": "チーム概要",
    "Submitted today": "本日の提出",
    "active interns": "名の有効なインターン",
    "Waiting for review": "レビュー待ち",
    "Open consults": "未解決の相談",
    "Active users": "有効なユーザー",
    "{0} admin, {1} mentors, {2} interns": "管理者 {0}名、メンター {1}名、インターン {2}名",
    "Mentors": "メンター",
    "Interns": "インターン",
    "Hello, {0}": "こんにちは、{0} さん",
    "Today's report": "今日の日報",
    "not written yet": "未作成",
    "Submitted this week": "今週の提出",
    "days so far": "日（今日まで）",
    "Avg. condition (7 days)": "平均体調（7日間）",
    "1 = bad, 5 = great": "1 = 悪い、5 = とても良い",
    "Your mentor asked for changes on:": "メンターから修正依頼があった日報：",
    "Recent reports": "最近の日報",
    "No reports yet.": "まだ日報はありません。",
    "of your interns": "名の担当インターン",
    "Waiting for your review": "あなたのレビュー待ち",
    "Low condition (3 days)": "体調不良（3日間）",
    "score 2 or below": "体調2以下",
    "Today": "今日",
    "Not submitted yet": "未提出",
    "Open consults (相談)": "未解決の相談",
    "No open consults.": "未解決の相談はありません。",
    "All caught up.": "すべて確認済みです。",
    "Check in with": "声をかけてほしいメンバー",
    "condition {0}/5": "体調 {0}/5",
    "View": "表示",
    "Open report": "日報を開く",
    # Users / layout
    "Home": "ホーム",
    "Welcome, {0}": "ようこそ、{0} さん",
    "You are logged in as {0}.": "{0} としてログインしています。",
    "New user": "新規ユーザー",
    "Edit user": "ユーザーを編集",
    "Edit {0}": "{0} を編集",
    "Users": "ユーザー",
    "My interns": "担当インターン",
    "Search name or email": "名前またはメールで検索",
    "All roles": "すべての役割",
    "Name": "名前",
    "Email": "メールアドレス",
    "Role": "役割",
    "Actions": "操作",
    "Active": "有効",
    "Inactive": "無効",
    "Deactivate": "無効にする",
    "Activate": "有効にする",
    "Are you sure you want to change the status of {0}?": "{0} さんの状態を変更しますか？",
    "Page {{page}} of {{pages}}, {{count}} users": "{{pages}}ページ中{{page}}ページ目（全{{count}}名）",
    "Login": "ログイン",
    "Logout": "ログアウト",
    "Password": "パスワード",
    "Demo accounts: admin@example.com, tanaka@example.com (mentor), aung@example.com (intern). Password: password123":
        "デモアカウント：admin@example.com、tanaka@example.com（メンター）、aung@example.com（インターン）。パスワード：password123",
    "Not assigned": "未設定",
    "Language": "言語",
    "No interns assigned yet.": "担当インターンはまだいません。",
    "Leave the password empty to keep the current one.": "パスワードを変更しない場合は空欄のままにしてください。",
    "Mentor (interns only)": "メンター（インターンのみ）",
    "No mentor": "メンターなし",
    "Ho-Ren-So Daily Report": "報連相 日報システム",
    "Toggle navigation": "メニューを開閉",
    "Back": "戻る",
}


def escape(text: str) -> str:
    return text.replace("\\", "\\\\").replace('"', '\\"')


def main() -> int:
    root = Path(__file__).resolve().parent.parent
    pot = (root / "resources/locales/default.pot").read_text(encoding="utf-8")
    msgids = [m.encode().decode("unicode_escape").encode("latin-1").decode("utf-8")
              for m in re.findall(r'^msgid "(.+)"$', pot, re.M)]

    missing = [m for m in msgids if m not in JA]
    if missing:
        print("Missing Japanese translations:")
        for m in missing:
            print("  -", m)
        return 1

    lines = [
        'msgid ""',
        'msgstr ""',
        '"Content-Type: text/plain; charset=UTF-8\\n"',
        '"Language: ja\\n"',
        "",
    ]
    for m in msgids:
        lines += [f'msgid "{escape(m)}"', f'msgstr "{escape(JA[m])}"', ""]
    (root / "resources/locales/ja/default.po").write_text("\n".join(lines), encoding="utf-8")
    print(f"Wrote {len(msgids)} translations.")
    return 0


if __name__ == "__main__":
    sys.exit(main())
